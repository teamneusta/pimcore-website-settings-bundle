<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Test;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\GetterMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\TypeMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\InMemoryWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject;

final class InMemoryWebsiteSettingReaderTest extends TestCase
{
    #[Test]
    public function it_reads_the_values_as_stored(): void
    {
        $folder = self::createStub(DataObject\Folder::class);
        $reader = (new InMemoryWebsiteSettingReader())
            ->set('active', true)
            ->set('max_items', 42)
            ->set('ids', '1, 2')
            ->set('folder', $folder);

        self::assertTrue($reader->getBool('active'));
        self::assertSame('42', $reader->getString('max_items'));
        self::assertSame(42, $reader->get('max_items', new IntValue()));
        self::assertSame([1, 2], $reader->get('ids', new IntList()));
        self::assertSame($folder, $reader->getObject('folder'));
        self::assertNull($reader->getString('unknown'));
    }

    #[Test]
    public function it_checks_the_stored_type(): void
    {
        $this->expectException(TypeMismatch::class);

        (new InMemoryWebsiteSettingReader())->set('active', true)->getString('active');
    }

    #[Test]
    public function it_falls_back_like_pimcore(): void
    {
        $reader = (new InMemoryWebsiteSettingReader())
            ->set('shop_name', 'Foo Shop')
            ->set('shop_name', 'Foo Laden', language: 'de')
            ->set('shop_name', 'Bar Shop', siteId: 3);

        self::assertSame('Foo Shop', $reader->getString('shop_name'));
        self::assertSame('Foo Laden', $reader->getString('shop_name', 'de'));
        self::assertSame('Foo Shop', $reader->getString('shop_name', 'fr'));
        self::assertSame('Bar Shop', $reader->getString('shop_name', 'de', siteId: 3));
        self::assertSame('Foo Laden', $reader->getString('shop_name', 'de', siteId: 5));
        self::assertNull((new InMemoryWebsiteSettingReader())->set('title', 'Titel', language: 'de')->getString('title', 'fr'));
        self::assertSame('Titel', (new InMemoryWebsiteSettingReader())->set('title', 'Titel', language: 'de')->getString('title', 'fr', fallbackLanguage: 'de'));
    }

    #[Test]
    public function it_applies_the_descriptions_of_the_enums(): void
    {
        $reader = new InMemoryWebsiteSettingReader([ShopSetting::class, ListingSetting::class]);

        self::assertSame(20, $reader->get(ListingSetting::PageSize, new IntValue()));

        $this->expectException(GetterMismatch::class);

        $reader->getString(ShopSetting::MaintenanceMode);
    }
}
