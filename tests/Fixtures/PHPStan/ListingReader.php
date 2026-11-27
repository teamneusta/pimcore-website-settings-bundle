<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * A reader of a project with its own getters for the settings with defaults.
 */
interface ListingReader
{
    #[ReadsWebsiteSetting(format: new IntValue())]
    public function getInt(ListingSetting $setting, ?\Stringable $locale = null): ?int;

    #[ReadsWebsiteSetting(Type::Bool)]
    public function isEnabled(ListingSetting $setting): ?bool;

    public function unmarked(ListingSetting $setting): ?int;
}
