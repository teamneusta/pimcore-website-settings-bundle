<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * Reads of a project's own reader analysed by the ReadWebsiteSettingRuleTest; the comments name the expected error.
 *
 * @param class-string<DataObject> $anyClass
 */
function ownReads(OwnReader $reader, string $anyClass): void
{
    // fitting reads
    $reader->isEnabled(ShopSetting::MaintenanceMode);
    $reader->getInt(ShopSetting::MaxItems);
    $reader->unmarked(ShopSetting::MaxItems);

    // mismatches
    $reader->isEnabled(ShopSetting::ShopName); // type
    $reader->getInt(ShopSetting::ShopName); // format
    $reader->getInt(setting: ShopSetting::MaintenanceMode); // named argument
    $reader->getTypedDocument(ShopSetting::ProductFolder, Document::class); // type only

    // the class of a typed getter
    $reader->getTypedObject(ShopSetting::ProductFolder, DataObject\Folder::class);
    $reader->getTypedObject(ShopSetting::ProductFolder, DataObject::class); // a parent class
    $reader->getTypedObject(ShopSetting::ProductFolder, $anyClass); // not constant, the type only
    $reader->getTypedObject(ElementSetting::AnyObject, DataObject\Concrete::class); // declared without a class
    $reader->getTypedObject(ShopSetting::ProductFolder, DataObject\Concrete::class); // class
    $reader->getTypedObject(class: DataObject\Concrete::class, setting: ShopSetting::ProductFolder); // named arguments
}
