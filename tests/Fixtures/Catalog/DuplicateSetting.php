<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

use Neusta\Pimcore\WebsiteSettingsBundle\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

enum DuplicateSetting: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(description: 'Uses a name of ShopSetting.', type: Type::Text)]
    case ShopName = 'shop_name';
}
