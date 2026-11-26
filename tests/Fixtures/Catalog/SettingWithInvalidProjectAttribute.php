<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

enum SettingWithInvalidProjectAttribute: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(description: 'Has an invalid attribute of the project.', type: Type::Bool)]
    #[CacheLifetime(0)]
    case Foo = 'foo';
}
