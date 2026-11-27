<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Twig;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\TypeMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\UndescribedSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * The website settings in templates, returned by the Twig function `website_settings()`.
 *
 * Reads through the reader service with all its checks. A language passed is always used, also for a setting
 * that is not localized; without one, a setting is read in the current language, or without language if it is
 * described and not localized.
 */
final readonly class WebsiteSettings
{
    /**
     * @internal
     */
    public function __construct(
        private WebsiteSettingReader $reader,
        private SettingCatalog $catalog,
        private CurrentLanguage $currentLanguage,
    ) {
    }

    /**
     * Reads a described setting as declared: in its format, or else as its type.
     *
     * @throws UndescribedSetting if the setting is not described
     * @throws TypeMismatch       if the setting is stored with another type
     * @throws InvalidValue       if the stored value cannot be converted by the format
     */
    public function get(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): mixed
    {
        $setting = $this->catalog->find($name) ?? throw UndescribedSetting::forTwig(SettingName::resolve($name));
        $metadata = $setting->metadata();
        $language = $this->language($name, $language);

        if (null !== $metadata->format) {
            return $this->reader->get($setting, $metadata->format, $language, $siteId);
        }

        return match ($metadata->type) {
            Type::Bool => $this->reader->getBool($setting, $language, $siteId),
            Type::Text => $this->reader->getString($setting, $language, $siteId),
            Type::Asset => $this->reader->getAsset($setting, $language, $siteId),
            Type::Document => $this->reader->getDocument($setting, $language, $siteId),
            Type::Object => $this->reader->getObject($setting, $language, $siteId),
        };
    }

    /**
     * @throws TypeMismatch if the setting is not stored as "bool"
     */
    public function bool(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): ?bool
    {
        return $this->reader->getBool($name, $this->language($name, $language), $siteId);
    }

    /**
     * @throws TypeMismatch if the setting is not stored as "text"
     */
    public function string(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): ?string
    {
        return $this->reader->getString($name, $this->language($name, $language), $siteId);
    }

    /**
     * @throws TypeMismatch if the setting is not stored as "asset"
     */
    public function asset(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): ?Asset
    {
        return $this->reader->getAsset($name, $this->language($name, $language), $siteId);
    }

    /**
     * @throws TypeMismatch if the setting is not stored as "document"
     */
    public function document(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): ?Document
    {
        return $this->reader->getDocument($name, $this->language($name, $language), $siteId);
    }

    /**
     * @throws TypeMismatch if the setting is not stored as "object"
     */
    public function object(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): ?DataObject
    {
        return $this->reader->getObject($name, $this->language($name, $language), $siteId);
    }

    /**
     * The language passed, whether the setting is localized or not; without one, the current language,
     * or none for a described setting that is not localized.
     */
    private function language(string|\BackedEnum $name, ?string $language): ?string
    {
        if (null !== $language) {
            return $language;
        }

        if (false === $this->catalog->find($name)?->metadata()->localized) {
            return null;
        }

        return $this->currentLanguage->language();
    }
}
