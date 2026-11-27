<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Twig;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\TypeMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\UndescribedSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\InMemoryWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\CurrentLanguage;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\WebsiteSettings;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

final class WebsiteSettingsTest extends TestCase
{
    private static function websiteSettings(InMemoryWebsiteSettingReader $reader, ?string $language = 'de'): WebsiteSettings
    {
        $currentLanguage = self::createStub(CurrentLanguage::class);
        $currentLanguage->method('language')->willReturn($language);

        return new WebsiteSettings($reader, new SettingCatalog([ShopSetting::class, ListingSetting::class]), $currentLanguage);
    }

    private static function reader(): InMemoryWebsiteSettingReader
    {
        return new InMemoryWebsiteSettingReader([ShopSetting::class, ListingSetting::class]);
    }

    #[Test]
    public function get_reads_a_described_setting_in_its_format(): void
    {
        $folder = self::createStub(DataObject\Folder::class);
        $websiteSettings = self::websiteSettings(self::reader()->set(ShopSetting::MaxItems, 42)->set(ShopSetting::ProductFolder, $folder));

        self::assertSame(42, $websiteSettings->get(ShopSetting::MaxItems));
        self::assertSame(42, $websiteSettings->get('max_items'));
        self::assertSame($folder, $websiteSettings->get(ShopSetting::ProductFolder));
    }

    #[Test]
    public function get_reads_a_described_setting_without_format_as_its_type(): void
    {
        $websiteSettings = self::websiteSettings(self::reader()->set(ShopSetting::MaintenanceMode, true)->set(ShopSetting::ShopName, 'Foo Shop'));

        self::assertTrue($websiteSettings->get(ShopSetting::MaintenanceMode));
        self::assertSame('Foo Shop', $websiteSettings->get(ShopSetting::ShopName));
    }

    #[Test]
    public function get_applies_the_default(): void
    {
        self::assertSame(20, self::websiteSettings(self::reader())->get(ListingSetting::PageSize));
    }

    #[Test]
    public function get_reads_in_the_current_language_unless_one_is_given(): void
    {
        $reader = self::reader()
            ->set(ShopSetting::ShopName, 'Foo Shop')
            ->set(ShopSetting::ShopName, 'Foo Laden', language: 'de')
            ->set(ShopSetting::ShopName, 'Foo Boutique', language: 'fr');

        self::assertSame('Foo Laden', self::websiteSettings($reader)->get(ShopSetting::ShopName));
        self::assertSame('Foo Boutique', self::websiteSettings($reader)->get(ShopSetting::ShopName, 'fr'));
        self::assertSame('Foo Shop', self::websiteSettings($reader, null)->get(ShopSetting::ShopName));
    }

    #[Test]
    public function a_described_setting_that_is_not_localized_is_read_without_language_unless_one_is_given(): void
    {
        $reader = self::reader()
            ->set(ShopSetting::MaxItems, 42)
            ->set(ShopSetting::MaxItems, 7, language: 'de');

        self::assertSame(42, self::websiteSettings($reader)->get(ShopSetting::MaxItems));
        self::assertSame('42', self::websiteSettings($reader)->string(ShopSetting::MaxItems));
        self::assertSame(7, self::websiteSettings($reader)->get(ShopSetting::MaxItems, 'de'));
    }

    #[Test]
    public function get_reads_the_value_of_a_site(): void
    {
        $reader = self::reader()->set(ShopSetting::MaxItems, 42)->set(ShopSetting::MaxItems, 7, siteId: 3);

        self::assertSame(7, self::websiteSettings($reader)->get(ShopSetting::MaxItems, siteId: 3));
    }

    #[Test]
    public function get_rejects_a_setting_without_description(): void
    {
        $this->expectException(UndescribedSetting::class);
        $this->expectExceptionMessage('The website setting "unknown" is not described, read it with bool(), string(), asset(), document() or object().');

        self::websiteSettings(self::reader())->get('unknown');
    }

    #[Test]
    public function the_typed_methods_read_settings_without_description(): void
    {
        $page = self::createStub(Document\Page::class);
        $websiteSettings = self::websiteSettings(self::reader()
            ->set('flag', true)
            ->set('greeting', 'Hallo', language: 'de')
            ->set('imprint', $page));

        self::assertTrue($websiteSettings->bool('flag'));
        self::assertSame('Hallo', $websiteSettings->string('greeting'));
        self::assertNull($websiteSettings->string('greeting', 'fr'));
        self::assertSame($page, $websiteSettings->document('imprint'));
        self::assertNull($websiteSettings->asset('logo'));
        self::assertNull($websiteSettings->object('folder'));
    }

    #[Test]
    public function the_typed_methods_check_the_stored_type(): void
    {
        $this->expectException(TypeMismatch::class);

        self::websiteSettings(self::reader()->set('flag', true))->string('flag');
    }
}
