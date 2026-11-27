<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Writer;

use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\PimcoreWebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\WebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;
use Pimcore\Model\Element\ElementInterface;
use Pimcore\Model\WebsiteSetting as PimcoreWebsiteSetting;

/**
 * Writes the website settings stored in Pimcore and clears its runtime caches, so reads see the change.
 * Prefer the service; create it only where there is no container, e.g. in migrations.
 */
final readonly class PimcoreWebsiteSettingWriter implements WebsiteSettingWriter
{
    /**
     * @param WebsiteConfig $config internal, for tests only
     */
    public function __construct(
        private WebsiteConfig $config = new PimcoreWebsiteConfig(),
    ) {
    }

    #[\Override]
    public function exists(Identifier $identifier): bool
    {
        return null !== $this->findExact($identifier);
    }

    /**
     * Returns exactly this stored setting, e.g. to restore it later.
     *
     * @internal
     */
    public function find(Identifier $identifier): ?WebsiteSetting
    {
        if (!$setting = $this->findExact($identifier)) {
            return null;
        }

        $value = $setting->getData();
        $data = match (Type::tryFrom($setting->getType() ?? '')) {
            Type::Bool => Data::bool(null === $value ? null : (bool) $value),
            Type::Text => Data::text(\is_scalar($value) && !\is_bool($value) ? $value : null),
            Type::Asset => Data::asset($value instanceof Asset ? $value : null),
            Type::Document => Data::document($value instanceof Document ? $value : null),
            Type::Object => Data::object($value instanceof DataObject ? $value : null),
            null => throw new \InvalidArgumentException(\sprintf('Website setting type "%s" is not supported.', $setting->getType() ?? '')),
        };

        return new WebsiteSetting($identifier, $data);
    }

    #[\Override]
    public function isStored(WebsiteSetting $websiteSetting): bool
    {
        $setting = $this->findExact($websiteSetting->identifier());
        $type = $websiteSetting->type();

        return null !== $setting
            && $type->value === $setting->getType()
            && self::comparable($type, $setting->getData()) === self::comparable($type, $websiteSetting->value());
    }

    #[\Override]
    public function save(WebsiteSetting $websiteSetting): void
    {
        if (!$setting = $this->findExact($websiteSetting->identifier())) {
            $setting = new PimcoreWebsiteSetting();
            $setting->setValues([
                'name' => $websiteSetting->name(),
                'siteId' => $websiteSetting->siteId(),
                'language' => $websiteSetting->language() ?? '',
            ]);
        }

        $setting->setValues([
            'type' => $websiteSetting->type()->value,
            'data' => $websiteSetting->value(),
        ]);

        try {
            $setting->save();
        } finally {
            // also if a listener rejects the save, since the changed model may be one of Pimcore's runtime cache
            $this->config->clearRuntimeCache();
        }
    }

    #[\Override]
    public function delete(Identifier $identifier): void
    {
        if (!$setting = $this->findExact($identifier)) {
            return;
        }

        try {
            $setting->delete();
        } finally {
            // also if a listener fails after the row is deleted
            $this->config->clearRuntimeCache();
        }
    }

    /**
     * Normalizes a stored or given value, e.g. "1" and true of a bool, or an element and its id.
     */
    private static function comparable(Type $type, mixed $value): bool|int|string|null
    {
        return match ($type) {
            Type::Bool => (bool) $value,
            Type::Text => \is_scalar($value) ? (string) $value : '',
            Type::Asset, Type::Document, Type::Object => match (true) {
                $value instanceof ElementInterface => $value->getId(),
                is_numeric($value) => (int) $value,
                default => null,
            },
        };
    }

    private function findExact(Identifier $identifier): ?PimcoreWebsiteSetting
    {
        $listing = new PimcoreWebsiteSetting\Listing();
        $listing->setCondition(
            "name = ? AND COALESCE(siteId, 0) = ? AND COALESCE(language, '') = ?",
            [$identifier->name(), $identifier->siteId() ?? 0, $identifier->language() ?? ''],
        );
        $listing->setLimit(1);

        return $listing->load()[0] ?? null;
    }
}
