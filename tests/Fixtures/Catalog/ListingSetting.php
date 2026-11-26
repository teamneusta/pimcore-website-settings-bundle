<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

enum ListingSetting: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(description: 'The number of products per page.', format: new IntValue(), default: 20)]
    #[WithoutCacheTag]
    case PageSize = 'page_size';

    #[Setting(
        description: 'Shows the teaser above the product list.',
        type: Type::Bool,
        default: false,
        deprecated: 'Use the teaser of the category instead.',
    )]
    case LegacyTeaser = 'legacy_teaser';
}
