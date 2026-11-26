<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

enum IntBackedSetting: int implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(description: 'Backed by int.', type: Type::Bool)]
    case Foo = 1;
}
