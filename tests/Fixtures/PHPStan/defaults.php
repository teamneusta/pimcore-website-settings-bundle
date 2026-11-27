<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\FloatValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\InMemoryWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;

use function PHPStan\Testing\assertType;

/**
 * The types of reads analysed by the DefaultedReadTypeExtensionTest.
 *
 * @param ValueFormat<int> $format
 */
function defaultedReads(
    WebsiteSettingReader $reader,
    ListingReader $listingReader,
    PimcoreWebsiteSettingReader $pimcoreReader,
    InMemoryWebsiteSettingReader $inMemoryReader,
    ValueFormat $format,
): void {
    // with a default
    assertType('int', $reader->get(ListingSetting::PageSize, new IntValue()));
    assertType('int', $reader->get('page_size', format: new IntValue()));
    assertType('float', $reader->get(ListingSetting::PageSize, new FloatValue()));
    assertType('string', $reader->getString(ListingSetting::PageSize));
    assertType('bool', $reader->getBool(ListingSetting::LegacyTeaser));
    assertType('bool', $reader->getBool('legacy_teaser', 'de'));
    assertType('int', $listingReader->getInt(ListingSetting::PageSize));
    assertType('bool', $listingReader->isEnabled(ListingSetting::LegacyTeaser));
    // read by its value at runtime, like a name, which finds the configured setting
    assertType('int', $reader->get(UnconfiguredSetting::PageSize, new IntValue()));

    // without a default, or not known to get it
    assertType('string|null', $reader->getString(ShopSetting::ShopName));
    assertType('bool|null', $reader->getBool(ListingSetting::PageSize));
    assertType('int|null', $reader->get(ListingSetting::PageSize, $format));
    assertType('int|null', $listingReader->getInt(ListingSetting::LegacyTeaser));
    assertType('int|null', $listingReader->unmarked(ListingSetting::PageSize));
    assertType('int|null', $reader->get(UnconfiguredSetting::TeaserCount, new IntValue()));
    assertType('int|null', $pimcoreReader->get(ListingSetting::PageSize, new IntValue()));
    assertType('int|null', $inMemoryReader->get(ListingSetting::PageSize, new IntValue()));
}
