<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

use Neusta\Pimcore\WebsiteSettingsBundle\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

enum SettingWithInvalidAttribute: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(description: ' ', type: Type::Bool)]
    case Foo = 'foo';
}
