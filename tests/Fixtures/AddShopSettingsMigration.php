<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures;

use Neusta\Pimcore\WebsiteSettingsBundle\Migration\AddWebsiteSettingsMigration;
use Neusta\Pimcore\WebsiteSettingsBundle\Migration\WebsiteSettingValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;

final class AddShopSettingsMigration extends AddWebsiteSettingsMigration
{
    #[\Override]
    protected function websiteSettings(): iterable
    {
        yield new WebsiteSettingValue(ShopSetting::MaxItems, 42);
        yield new WebsiteSettingValue(ShopSetting::ShopName, 'Foo Laden', language: 'de');
        yield new WebsiteSettingValue('legacy_flag', true, siteId: 3);
    }
}
