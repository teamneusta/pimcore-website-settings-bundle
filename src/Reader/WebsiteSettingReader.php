<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\TypeMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * Reads website settings as their concrete PHP type, null if the setting does not exist.
 * Cached for the current site, uncached as soon as `$siteId` or `$fallbackLanguage` is given.
 */
interface WebsiteSettingReader
{
    /**
     * @throws TypeMismatch              if the website setting exists but is not of type "bool"
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function getBool(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?bool;

    /**
     * @throws TypeMismatch              if the website setting exists but is not of type "text"
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function getString(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?string;

    /**
     * @throws TypeMismatch              if the website setting exists but is not of type "asset"
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function getAsset(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Asset;

    /**
     * @throws TypeMismatch              if the website setting exists but is not of type "document"
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function getDocument(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?Document;

    /**
     * @throws TypeMismatch              if the website setting exists but is not of type "object"
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function getObject(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): ?DataObject;

    /**
     * Reads the setting in the given format, e.g. `get('max_items', new IntValue())`.
     *
     * Also returns null for an empty text, since Pimcore's cache stores an unset text as "".
     *
     * @template T
     *
     * @param ValueFormat<T> $format
     *
     * @return T|null
     *
     * @throws TypeMismatch              if the website setting exists but is not of the format's type
     * @throws InvalidValue              if the stored value cannot be converted by the format
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function get(string|\BackedEnum $name, ValueFormat $format, ?string $language = null, ?int $siteId = null, ?string $fallbackLanguage = null): mixed;
}
