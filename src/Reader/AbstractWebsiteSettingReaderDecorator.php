<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * Base class for decorators of the {@see WebsiteSettingReader}: override {@see self::beforeRead()} to check a call
 * and {@see self::afterRead()} to observe or replace a value. Decorate `neusta_pimcore_website_settings.reader`.
 */
abstract class AbstractWebsiteSettingReaderDecorator implements WebsiteSettingReader
{
    public function __construct(
        private readonly WebsiteSettingReader $inner,
        private readonly SettingCatalog $catalog,
    ) {
    }

    #[\Override]
    final public function getBool(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?bool
    {
        $context = $this->context($name, __FUNCTION__, Type::Bool, null, $language, $siteId, $fallbackLanguage);
        $this->beforeRead($context);

        return $this->afterRead($context, $this->inner->getBool($name, $language, $siteId, $fallbackLanguage));
    }

    #[\Override]
    final public function getString(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?string
    {
        $context = $this->context($name, __FUNCTION__, Type::Text, null, $language, $siteId, $fallbackLanguage);
        $this->beforeRead($context);

        return $this->afterRead($context, $this->inner->getString($name, $language, $siteId, $fallbackLanguage));
    }

    #[\Override]
    final public function getAsset(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Asset
    {
        $context = $this->context($name, __FUNCTION__, Type::Asset, null, $language, $siteId, $fallbackLanguage);
        $this->beforeRead($context);

        return $this->afterRead($context, $this->inner->getAsset($name, $language, $siteId, $fallbackLanguage));
    }

    #[\Override]
    final public function getDocument(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Document
    {
        $context = $this->context($name, __FUNCTION__, Type::Document, null, $language, $siteId, $fallbackLanguage);
        $this->beforeRead($context);

        return $this->afterRead($context, $this->inner->getDocument($name, $language, $siteId, $fallbackLanguage));
    }

    #[\Override]
    final public function getObject(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?DataObject
    {
        $context = $this->context($name, __FUNCTION__, Type::Object, null, $language, $siteId, $fallbackLanguage);
        $this->beforeRead($context);

        return $this->afterRead($context, $this->inner->getObject($name, $language, $siteId, $fallbackLanguage));
    }

    #[\Override]
    final public function get(string|\BackedEnum $name, ValueFormat $format, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): mixed
    {
        $context = $this->context($name, __FUNCTION__, $format->type(), $format, $language, $siteId, $fallbackLanguage);
        $this->beforeRead($context);

        return $this->afterRead($context, $this->inner->get($name, $format, $language, $siteId, $fallbackLanguage));
    }

    /**
     * Called before the setting is read, e.g. to reject the call.
     */
    protected function beforeRead(ReadContext $context): void
    {
    }

    /**
     * Called with the value the inner reader returned; returns the value to hand on.
     *
     * @template T
     *
     * @param T $value
     *
     * @return T|null
     */
    protected function afterRead(ReadContext $context, mixed $value): mixed
    {
        return $value;
    }

    /**
     * @param ValueFormat<mixed>|null $format
     */
    private function context(
        string|\BackedEnum $name,
        string $getter,
        Type $type,
        ?ValueFormat $format,
        ?string $language,
        ?int $siteId,
        ?string $fallbackLanguage,
    ): ReadContext {
        return new ReadContext(
            SettingName::resolve($name),
            $getter,
            $type,
            $format,
            $this->catalog->find($name),
            $language,
            $siteId,
            $fallbackLanguage,
        );
    }
}
