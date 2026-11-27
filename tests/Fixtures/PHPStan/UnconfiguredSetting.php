<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;

/**
 * Described, but not among the enums configured for the extension, so it gets no default at runtime.
 */
enum UnconfiguredSetting: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(description: 'The number of teasers.', format: new IntValue(), default: 3)]
    case TeaserCount = 'teaser_count';

    #[Setting(description: 'The number of products per page, also configured as a case of another enum.', format: new IntValue())]
    case PageSize = 'page_size';
}
