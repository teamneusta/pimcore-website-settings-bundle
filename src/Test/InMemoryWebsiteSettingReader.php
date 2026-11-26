<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Test;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\DefaultingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\DeprecationTriggeringWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\GetterVerifyingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * A reader of website settings in memory for unit tests, without database or kernel.
 *
 * Values are set as stored (a bool, a text, numbers as text, or an element) and read like from Pimcore,
 * including types, formats and the fallbacks of site and language. With the described enums,
 * it also applies their defaults and deprecations and verifies the getters.
 */
final readonly class InMemoryWebsiteSettingReader implements WebsiteSettingReader
{
    private InMemoryWebsiteConfig $config;
    private WebsiteSettingReader $reader;

    /**
     * @param list<class-string<DescribedWebsiteSetting>> $enums
     */
    public function __construct(array $enums = [])
    {
        $this->config = new InMemoryWebsiteConfig();
        $reader = new PimcoreWebsiteSettingReader($this->config);

        if ([] !== $enums) {
            $catalog = new SettingCatalog($enums);
            $reader = new GetterVerifyingWebsiteSettingReader(
                new DefaultingWebsiteSettingReader(new DeprecationTriggeringWebsiteSettingReader($reader, $catalog), $catalog),
                $catalog,
            );
        }

        $this->reader = $reader;
    }

    /**
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function set(
        string|\BackedEnum $name,
        bool|int|float|string|Asset|Document|DataObject|null $value,
        ?string $language = null,
        ?int $siteId = null,
    ): self {
        $this->config->set(
            SettingName::resolve($name),
            $siteId,
            $language ?? '',
            \is_int($value) || \is_float($value) ? (string) $value : $value,
        );

        return $this;
    }

    #[\Override]
    public function getBool(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?bool
    {
        return $this->reader->getBool($name, $language, $siteId, $fallbackLanguage);
    }

    #[\Override]
    public function getString(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?string
    {
        return $this->reader->getString($name, $language, $siteId, $fallbackLanguage);
    }

    #[\Override]
    public function getAsset(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Asset
    {
        return $this->reader->getAsset($name, $language, $siteId, $fallbackLanguage);
    }

    #[\Override]
    public function getDocument(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Document
    {
        return $this->reader->getDocument($name, $language, $siteId, $fallbackLanguage);
    }

    #[\Override]
    public function getObject(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?DataObject
    {
        return $this->reader->getObject($name, $language, $siteId, $fallbackLanguage);
    }

    #[\Override]
    public function get(string|\BackedEnum $name, ValueFormat $format, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): mixed
    {
        return $this->reader->get($name, $format, $language, $siteId, $fallbackLanguage);
    }
}
