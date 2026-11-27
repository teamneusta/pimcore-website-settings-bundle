<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\TypeMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\PimcoreWebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\WebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * Reads the website settings stored in Pimcore, without the decorators of the reader service.
 * Prefer the service; create it only where there is no container.
 *
 * @phpstan-type Resolved array{type: Type, value: mixed}
 */
final readonly class PimcoreWebsiteSettingReader implements WebsiteSettingReader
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

    /**
     * @throws TypeMismatch if the website setting exists but is not of type $expectedType
     */
    private function getTypedValue(string $name, Type $expectedType, ?string $language, ?int $siteId, ?string $fallbackLanguage): mixed
    {
        if (null === $resolved = $this->resolve($name, $language, $siteId, $fallbackLanguage)) {
            return null;
        }

        if ($expectedType !== $resolved['type']) {
            throw TypeMismatch::forType($name, $expectedType, $resolved['type']);
        }

        return $resolved['value'];
    }

    /**
     * Without a site, the cached website config resolves the current site like Pimcore does, also in the editmode.
     *
     * @return Resolved|null
     */
    private function resolve(string $name, ?string $language, ?int $siteId, ?string $fallbackLanguage): ?array
    {
        if (null !== $siteId) {
            return $this->config->stored($name, $siteId, $language, $fallbackLanguage);
        }

        if (null !== $resolved = $this->resolveFromCache($name, $language)) {
            return $resolved;
        }

        // the config of a language also holds the values for all languages, so this falls back like Pimcore's lookup
        if (null === $fallbackLanguage) {
            return null;
        }

        return $this->resolveFromCache($name, $fallbackLanguage);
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
}
