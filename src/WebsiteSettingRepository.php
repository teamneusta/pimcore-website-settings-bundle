<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\TypeMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\PimcoreWebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\WebsiteConfig;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;
use Pimcore\Model\Element\ElementInterface;
use Pimcore\Model\WebsiteSetting as PimcoreWebsiteSetting;

/**
 * Reads and writes the website settings stored in Pimcore, without the decorators of the reader service.
 * Prefer the services; create it only where there are none, e.g. in migrations.
 *
 * @phpstan-type Resolved array{type: Type, value: mixed}
 */
final readonly class WebsiteSettingRepository implements WebsiteSettingReader, WebsiteSettingWriteRepository
{
    /**
     * @param WebsiteConfig $config internal, for tests only
     */
    public function __construct(
        private WebsiteConfig $config = new PimcoreWebsiteConfig(),
    ) {
    }

    #[\Override]
    public function getBool(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?bool
    {
        $value = $this->getTypedValue(SettingName::resolve($name), Type::Bool, $language, $siteId, $fallbackLanguage);

        return \is_bool($value) ? $value : null;
    }

    #[\Override]
    public function getString(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?string
    {
        $value = $this->getTypedValue(SettingName::resolve($name), Type::Text, $language, $siteId, $fallbackLanguage);

        return \is_string($value) ? $value : null;
    }

    #[\Override]
    public function getAsset(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Asset
    {
        $value = $this->getTypedValue(SettingName::resolve($name), Type::Asset, $language, $siteId, $fallbackLanguage);

        return $value instanceof Asset ? $value : null;
    }

    #[\Override]
    public function getDocument(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Document
    {
        $value = $this->getTypedValue(SettingName::resolve($name), Type::Document, $language, $siteId, $fallbackLanguage);

        return $value instanceof Document ? $value : null;
    }

    #[\Override]
    public function getObject(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?DataObject
    {
        $value = $this->getTypedValue(SettingName::resolve($name), Type::Object, $language, $siteId, $fallbackLanguage);

        return $value instanceof DataObject ? $value : null;
    }

    #[\Override]
    public function get(string|\BackedEnum $name, ValueFormat $format, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): mixed
    {
        $name = SettingName::resolve($name);
        $value = $this->getTypedValue($name, $format->type(), $language, $siteId, $fallbackLanguage);

        if (null === $value || '' === $value) {
            return null;
        }

        try {
            return $format->convert($value);
        } catch (InvalidValue $e) {
            throw InvalidValue::forSetting($name, $e);
        }
    }

    #[\Override]
    public function exists(Identifier $identifier): bool
    {
        return null !== $this->findExact($identifier);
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

        $setting->save();

        $this->config->clearRuntimeCache();
    }

    #[\Override]
    public function delete(Identifier $identifier): void
    {
        if ($setting = $this->findExact($identifier)) {
            $setting->delete();
            $this->config->clearRuntimeCache();
        }
    }

    /**
     * @throws TypeMismatch if the website setting exists but is not of type $expectedType
     */
    private function getTypedValue(string $name, Type $expectedType, ?string $language, ?int $siteId, ?string $fallbackLanguage): mixed
    {
        $resolved = null === $siteId && null === $fallbackLanguage
            ? $this->resolveFromCache($name, $language)
            : $this->resolveDirect($name, $language, $siteId, $fallbackLanguage);

        if (null === $resolved) {
            return null;
        }

        if ($expectedType !== $resolved['type']) {
            throw TypeMismatch::forType($name, $expectedType, $resolved['type']);
        }

        return $resolved['value'];
    }

    /**
     * @return Resolved|null
     */
    private function resolveFromCache(string $name, ?string $language): ?array
    {
        $value = $this->config->value($name, $language);

        $type = match (true) {
            \is_bool($value) => Type::Bool,
            \is_string($value) => Type::Text,
            $value instanceof Asset => Type::Asset,
            $value instanceof Document => Type::Document,
            $value instanceof DataObject => Type::Object,
            default => null,
        };

        return null === $type ? null : ['type' => $type, 'value' => $value];
    }

    /**
     * @return Resolved|null
     */
    private function resolveDirect(string $name, ?string $language, ?int $siteId, ?string $fallbackLanguage): ?array
    {
        if (!$setting = PimcoreWebsiteSetting::getByName($name, $siteId, $language, $fallbackLanguage)) {
            return null;
        }

        if (!$type = Type::tryFrom($setting->getType() ?? '')) {
            throw new \InvalidArgumentException(\sprintf('Website setting type "%s" is not supported.', $setting->getType() ?? ''));
        }

        $value = $setting->getData();

        // elements are already resolved by getData()
        return ['type' => $type, 'value' => match (true) {
            null === $value => null,
            Type::Bool === $type => (bool) $value,
            Type::Text === $type && \is_scalar($value) => (string) $value,
            default => $value,
        }];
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
