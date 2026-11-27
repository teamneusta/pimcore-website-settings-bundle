<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * An element setting declared by its type only, without a class.
 */
enum ElementSetting: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(description: 'Any object.', type: Type::Object)]
    case AnyObject = 'any_object';
}
