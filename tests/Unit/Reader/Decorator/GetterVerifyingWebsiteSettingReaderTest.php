<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\GetterMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DocumentOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\FloatValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\GetterVerifyingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryWebsiteConfig;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

final class GetterVerifyingWebsiteSettingReaderTest extends TestCase
{
    private static function reader(): GetterVerifyingWebsiteSettingReader
    {
        return new GetterVerifyingWebsiteSettingReader(
            new PimcoreWebsiteSettingReader(new InMemoryWebsiteConfig()),
            new SettingCatalog([ShopSetting::class]),
        );
    }

    #[Test]
    public function it_allows_a_getter_of_the_declared_type(): void
    {
        $this->expectNotToPerformAssertions();

        $reader = self::reader();
        $reader->getBool(ShopSetting::MaintenanceMode);
        $reader->getString('shop_name');
        $reader->getString(ShopSetting::MaxItems); // the raw text of a formatted setting
        $reader->getObject(ShopSetting::ProductFolder);
    }

    #[Test]
    public function it_allows_a_format_accepting_the_declared_format(): void
    {
        $this->expectNotToPerformAssertions();

        $reader = self::reader();
        $reader->get(ShopSetting::MaxItems, new IntValue());
        $reader->get(ShopSetting::MaxItems, new FloatValue());
        $reader->get(ShopSetting::ProductFolder, new ObjectOf(DataObject::class));
        $reader->get(ShopSetting::ProductFolder, new ObjectOf(DataObject\Folder::class));
    }

    #[Test]
    public function it_allows_anything_for_a_setting_without_description(): void
    {
        $this->expectNotToPerformAssertions();

        self::reader()->get('unknown', new IntList());
    }

    #[Test]
    public function it_rejects_a_getter_of_another_type(): void
    {
        $this->expectException(GetterMismatch::class);
        $this->expectExceptionMessage('getString() cannot read the website setting "maintenance_mode", which is declared as type "bool".');

        self::reader()->getString(ShopSetting::MaintenanceMode);
    }

    #[Test]
    public function it_rejects_a_format_not_accepting_the_declared_format(): void
    {
        $this->expectException(GetterMismatch::class);
        $this->expectExceptionMessage(\sprintf(
            'get() with the format "%s" cannot read the website setting "max_items", which is declared as type "text" with the format "%s".',
            IntList::class,
            IntValue::class,
        ));

        self::reader()->get('max_items', new IntList());
    }

    #[Test]
    public function it_rejects_a_format_for_a_setting_declared_without_format(): void
    {
        $this->expectException(GetterMismatch::class);

        self::reader()->get(ShopSetting::ShopName, new IntValue());
    }

    #[Test]
    public function it_rejects_a_format_of_another_type(): void
    {
        $this->expectException(GetterMismatch::class);

        self::reader()->get(ShopSetting::ProductFolder, new DocumentOf(Document::class));
    }

    #[Test]
    public function it_rejects_a_narrower_element_class(): void
    {
        $this->expectException(GetterMismatch::class);

        self::reader()->get(ShopSetting::ProductFolder, new ObjectOf(DataObject\Concrete::class));
    }
}
