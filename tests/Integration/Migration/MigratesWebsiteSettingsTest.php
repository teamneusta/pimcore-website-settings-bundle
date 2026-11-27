<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Migration;

use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\WebsiteSettingMigration;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\PimcoreWebsiteSettingWriter;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Model\DataObject;
use Pimcore\Test\KernelTestCase;

final class MigratesWebsiteSettingsTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    private WebsiteSettingMigration $migration;
    private PimcoreWebsiteSettingReader $reader;
    private PimcoreWebsiteSettingWriter $writer;

    #[\Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $this->migration = new WebsiteSettingMigration();
        $this->reader = new PimcoreWebsiteSettingReader();
        $this->writer = new PimcoreWebsiteSettingWriter();
    }

    #[Test]
    public function it_adds_a_described_setting_with_its_type(): void
    {
        $this->migration->add(ShopSetting::MaxItems, 42);

        self::assertSame(42, $this->reader->get(ShopSetting::MaxItems, new IntValue()));
        self::assertSame(['Added the website setting "max_items".'], $this->migration->messages);
    }

    #[Test]
    public function it_takes_the_type_of_a_setting_without_description_from_the_value(): void
    {
        $this->migration->add('legacy_flag', true);
        $this->migration->add('legacy_limit', 5);

        self::assertTrue($this->reader->getBool('legacy_flag'));
        self::assertSame('5', $this->reader->getString('legacy_limit'));
    }

    #[Test]
    public function it_adds_an_empty_setting_without_description_with_the_given_type(): void
    {
        $this->migration->add('legacy_text', type: Type::Text);

        self::assertSame('', $this->reader->getString('legacy_text', siteId: 0));
        self::assertTrue($this->writer->exists(new Identifier('legacy_text', null, null)));
    }

    #[Test]
    public function it_adds_the_default_of_a_described_setting_without_value(): void
    {
        $this->migration->add(ListingSetting::PageSize);

        self::assertSame('20', $this->reader->getString(ListingSetting::PageSize));
    }

    #[Test]
    public function it_adds_an_empty_setting(): void
    {
        $this->migration->add(ShopSetting::ProductFolder);

        self::assertTrue($this->writer->exists(new Identifier(ShopSetting::ProductFolder, null, null)));
        self::assertNull($this->reader->getObject(ShopSetting::ProductFolder, siteId: 0));
    }

    #[Test]
    public function it_adds_an_element(): void
    {
        $folder = DataObject::getById(1);
        self::assertNotNull($folder);

        $this->migration->add(ShopSetting::ProductFolder, $folder, siteId: 3);

        self::assertSame(1, $this->reader->getObject(ShopSetting::ProductFolder, siteId: 3)?->getId());
        self::assertSame(['Added the website setting "product_folder" (site 3).'], $this->migration->messages);
    }

    #[Test]
    public function it_keeps_an_existing_value(): void
    {
        $this->writer->save(new WebsiteSetting(new Identifier(ShopSetting::ShopName, null, 'de'), Data::text('Foo Laden')));

        $this->migration->add(ShopSetting::ShopName, 'Bar', language: 'de');

        self::assertSame('Foo Laden', $this->reader->getString(ShopSetting::ShopName, 'de', siteId: 0));
        self::assertSame(['The website setting "shop_name" (language "de") exists already, skipping.'], $this->migration->messages);
    }

    /**
     * Pimcore would fall back from the site to the global value, which must not count as existing.
     */
    #[Test]
    public function it_adds_a_site_value_next_to_the_global_one(): void
    {
        $this->migration->add(ShopSetting::MaxItems, 42);
        $this->migration->add(ShopSetting::MaxItems, 7, siteId: 3);

        self::assertSame(42, $this->reader->get(ShopSetting::MaxItems, new IntValue(), siteId: 0));
        self::assertSame(7, $this->reader->get(ShopSetting::MaxItems, new IntValue(), siteId: 3));
    }

    #[Test]
    public function it_deletes_exactly_the_given_setting(): void
    {
        $this->migration->add(ShopSetting::MaxItems, 42);
        $this->migration->add(ShopSetting::MaxItems, 7, siteId: 3);

        $this->migration->delete(ShopSetting::MaxItems, siteId: 3);
        $this->migration->delete(ShopSetting::MaxItems, siteId: 5);

        self::assertTrue($this->writer->exists(new Identifier(ShopSetting::MaxItems, null, null)));
        self::assertFalse($this->writer->exists(new Identifier(ShopSetting::MaxItems, 3, null)));
        self::assertSame([
            'Added the website setting "max_items".',
            'Added the website setting "max_items" (site 3).',
            'Deleted the website setting "max_items" (site 3).',
            'The website setting "max_items" (site 5) does not exist, skipping.',
        ], $this->migration->messages);
    }

    #[Test]
    public function it_rejects_a_type_differing_from_the_description(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The type "bool" differs from the type "text" of the website setting "max_items".');

        $this->migration->add(ShopSetting::MaxItems, true, type: Type::Bool);
    }

    #[Test]
    public function it_requires_the_type_of_an_empty_setting_without_description(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The type of the website setting "legacy_text" is required, it is neither described nor given by a value.');

        $this->migration->add('legacy_text');
    }

    #[Test]
    public function it_rejects_a_value_invalid_for_the_format(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The value of the website setting "max_items" is invalid: Expected an integer.');

        $this->migration->add(ShopSetting::MaxItems, 'many');
    }

    #[Test]
    public function it_rejects_a_value_not_fitting_the_type(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A value of type "string" does not fit the type "bool" of the website setting "maintenance_mode".');

        $this->migration->add(ShopSetting::MaintenanceMode, 'yes');
    }
}
