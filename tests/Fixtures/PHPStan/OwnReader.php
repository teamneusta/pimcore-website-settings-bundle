<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * A reader of a project with its own getters, marked for the PHPStan extension.
 */
interface OwnReader
{
    #[ReadsWebsiteSetting(Type::Bool)]
    public function isEnabled(ShopSetting $setting, ?\Stringable $locale = null): ?bool;

    #[ReadsWebsiteSetting(format: new IntValue())]
    public function getInt(ShopSetting $setting, ?\Stringable $locale = null): ?int;

    /**
     * @param class-string<Document> $type
     */
    #[ReadsWebsiteSetting(Type::Document)]
    public function getTypedDocument(ShopSetting $setting, string $type, ?\Stringable $locale = null): ?Document;

    /**
     * @param class-string<DataObject> $class
     */
    #[ReadsWebsiteSetting(Type::Object, classParameter: 'class')]
    public function getTypedObject(ShopSetting|ElementSetting $setting, string $class, ?\Stringable $locale = null): ?DataObject;

    public function unmarked(ShopSetting $setting): mixed;
}
