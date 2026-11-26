<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\DateValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\FloatValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\InMemoryWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\IntBackedSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Pimcore\Model\DataObject;

/**
 * Reads analysed by the ReadWebsiteSettingRuleTest; the comments name the expected error.
 *
 * @param ValueFormat<mixed> $format
 */
function reads(WebsiteSettingReader $reader, InMemoryWebsiteSettingReader $inMemoryReader, string $name, ValueFormat $format, OtherReader $other): void
{
    // fitting reads
    $reader->getBool(ShopSetting::MaintenanceMode);
    $reader->getString(ShopSetting::ShopName, 'de');
    $reader->getString(ShopSetting::MaxItems);
    $reader->get(ShopSetting::MaxItems, new IntValue());
    $reader->get(ShopSetting::MaxItems, new FloatValue());
    $reader->get(ShopSetting::ProductFolder, new ObjectOf(DataObject::class));
    $reader->get(ShopSetting::MaxItems, $format);
    $reader->getObject(name: ShopSetting::ProductFolder);
    $reader->getBool($name);
    $reader->getBool('unknown');
    $other->getBool(ShopSetting::MaxItems);

    // mismatches
    $reader->getBool(ShopSetting::MaxItems); // getBool on text
    $reader->getBool('max_items'); // by its name
    $inMemoryReader->getDocument(ShopSetting::ShopName); // on an implementation
    $reader->get(ShopSetting::MaxItems, new DateValue('d.m.Y')); // format does not accept
    $reader->get(ShopSetting::ShopName, new IntValue()); // declared without a format
    $reader->get(ShopSetting::ShopName, $format); // declared without a format, unknown format
    $reader->get(format: new ObjectOf(DataObject::class), name: ShopSetting::MaxItems); // named arguments

    // deprecated
    $reader->getBool(ListingSetting::LegacyTeaser);

    // backed by int
    $reader->getBool(IntBackedSetting::Foo);
}
