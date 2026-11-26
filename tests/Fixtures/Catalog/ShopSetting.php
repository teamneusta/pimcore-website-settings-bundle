<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\LocalizedText;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\DataObject\Folder;
use Symfony\Component\Translation\TranslatableMessage;

enum ShopSetting: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(
        description: 'Shows the maintenance page instead of the shop.',
        type: Type::Bool,
        group: ShopSettingGroup::General,
        environments: ['prod'],
    )]
    case MaintenanceMode = 'maintenance_mode';

    #[Setting(
        description: new LocalizedText(en: 'The name of the shop.', de: 'Der Name des Shops.'),
        type: Type::Text,
        group: ShopSettingGroup::General,
        localized: true,
    )]
    case ShopName = 'shop_name';

    #[Setting(
        description: new TranslatableMessage('website_settings.max_items'),
        format: new IntValue(),
        group: ShopSettingGroup::Catalog,
        required: true,
    )]
    case MaxItems = 'max_items';

    #[Setting(
        description: 'The folder the products are imported into.',
        format: new ObjectOf(Folder::class),
        siteSpecific: true,
    )]
    case ProductFolder = 'product_folder';
}
