<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * Records every read for the profiler, also the rejected ones; the outermost decorator of the reader.
 *
 * @internal
 */
final readonly class TracingWebsiteSettingReader implements WebsiteSettingReader
{
    public function __construct(
        private WebsiteSettingReader $inner,
        private WebsiteSettingTrace $trace,
    ) {
    }

    #[\Override]
    public function getBool(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?bool
    {
        return $this->trace->read($name, __FUNCTION__, null, $language, $siteId, $fallbackLanguage,
            fn () => $this->inner->getBool($name, $language, $siteId, $fallbackLanguage),
        );
    }

    #[\Override]
    public function getString(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?string
    {
        return $this->trace->read($name, __FUNCTION__, null, $language, $siteId, $fallbackLanguage,
            fn () => $this->inner->getString($name, $language, $siteId, $fallbackLanguage),
        );
    }

    #[\Override]
    public function getAsset(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Asset
    {
        return $this->trace->read($name, __FUNCTION__, null, $language, $siteId, $fallbackLanguage,
            fn () => $this->inner->getAsset($name, $language, $siteId, $fallbackLanguage),
        );
    }

    #[\Override]
    public function getDocument(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Document
    {
        return $this->trace->read($name, __FUNCTION__, null, $language, $siteId, $fallbackLanguage,
            fn () => $this->inner->getDocument($name, $language, $siteId, $fallbackLanguage),
        );
    }

    #[\Override]
    public function getObject(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?DataObject
    {
        return $this->trace->read($name, __FUNCTION__, null, $language, $siteId, $fallbackLanguage,
            fn () => $this->inner->getObject($name, $language, $siteId, $fallbackLanguage),
        );
    }

    #[\Override]
    public function get(string|\BackedEnum $name, ValueFormat $format, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): mixed
    {
        return $this->trace->read($name, __FUNCTION__, $format, $language, $siteId, $fallbackLanguage,
            fn () => $this->inner->get($name, $format, $language, $siteId, $fallbackLanguage),
        );
    }
}
