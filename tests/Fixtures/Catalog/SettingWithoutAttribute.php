<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

use Neusta\Pimcore\WebsiteSettingsBundle\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\DescribedWebsiteSetting;

enum SettingWithoutAttribute: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    case Foo = 'foo';
}
