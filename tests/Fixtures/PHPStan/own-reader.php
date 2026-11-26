<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Pimcore\Model\Document;

/**
 * Reads of a project's own reader analysed by the ReadWebsiteSettingRuleTest; the comments name the expected error.
 */
function ownReads(OwnReader $reader): void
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
}
