<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Documentation;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\RowAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingRow;
use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\WebsiteSettingDocs;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryStoredSettings;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;

final class WebsiteSettingDocsTest extends TestCase
{
    /**
     * @param list<WebsiteSettingRow> $rows
     *
     * @return array<string, array<string, mixed>> the entries by name
     */
    private static function build(array $rows, string $locale = 'en'): array
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['website_settings.max_items' => 'Max. Anzahl der Artikel'], 'de');

        $storedSettings = new InMemoryStoredSettings($rows, ['en', 'de']);
        $catalog = new SettingCatalog([ShopSetting::class]);
        $docs = new WebsiteSettingDocs($catalog, new WebsiteSettingAuditor($catalog, $storedSettings, new RowAuditor('prod')), $storedSettings, $translator);

        $entries = [];
        foreach ($docs->build($locale) as $entry) {
            $entries[$entry['name']] = $entry;
        }

        return $entries;
    }

    #[Test]
    public function it_describes_every_setting(): void
    {
        self::assertSame([
            'name' => 'max_items',
            'described' => true,
            'group' => 'Catalog',
            'groupOrder' => 1,
            'type' => 'text',
            'format' => 'IntValue',
            'localized' => false,
            'siteSpecific' => false,
            'required' => true,
            'default' => '',
            'deprecated' => '',
            'environments' => [],
            'languages' => [],
            'sites' => [3],
            'description' => 'Max. Anzahl der Artikel',
            'status' => 'warning',
            'findings' => ['Has values for the sites 3, but is not marked as site-specific.'],
        ], self::build([
            new WebsiteSettingRow('max_items', 'text', null, '', '42'),
            new WebsiteSettingRow('max_items', 'text', 3, '', '7'),
        ], 'de')['max_items']);
    }

    #[Test]
    public function it_sorts_by_group_then_name(): void
    {
        self::assertSame(
            ['maintenance_mode', 'shop_name', 'max_items', 'product_folder', 'unknown'],
            array_keys(self::build([new WebsiteSettingRow('unknown', 'text', null, '', 'foo')])),
        );
    }

    #[Test]
    public function it_translates_the_description_into_the_locale(): void
    {
        $entries = self::build([], 'de');

        self::assertSame('Der Name des Shops.', $entries['shop_name']['description']);
        self::assertSame('Shows the maintenance page instead of the shop.', $entries['maintenance_mode']['description']);
    }

    #[Test]
    public function it_reports_a_description_without_translation(): void
    {
        $entry = self::build([new WebsiteSettingRow('max_items', 'text', null, '', '42')], 'en')['max_items'];

        self::assertSame('website_settings.max_items', $entry['description']);
        self::assertSame('warning', $entry['status']);
        self::assertSame(['The description has no text in the language "en".'], $entry['findings']);
    }

    #[Test]
    public function it_reports_a_localized_description_without_text_in_the_locale(): void
    {
        $entry = self::build([new WebsiteSettingRow('shop_name', 'text', null, '', 'Foo Shop')], 'fr')['shop_name'];

        self::assertSame('The name of the shop.', $entry['description']);
        self::assertSame(['The description has no text in the language "fr".'], $entry['findings']);
    }

    #[Test]
    public function it_lists_the_stored_languages_and_the_errors(): void
    {
        $entry = self::build([
            new WebsiteSettingRow('shop_name', 'text', null, 'en', 'Foo Shop'),
            new WebsiteSettingRow('shop_name', 'text', null, 'de', 'Foo Laden'),
            new WebsiteSettingRow('shop_name', 'bool', null, '', true),
        ])['shop_name'];

        self::assertSame(['de', 'en'], $entry['languages']);
        self::assertSame('error', $entry['status']);
    }

    #[Test]
    public function it_lists_stored_settings_without_description(): void
    {
        $entry = self::build([new WebsiteSettingRow('unknown', 'text', 2, 'de', 'foo')])['unknown'];

        self::assertFalse($entry['described']);
        self::assertSame(['de'], $entry['languages']);
        self::assertSame([2], $entry['sites']);
        self::assertSame(['Is stored, but not described.'], $entry['findings']);
    }

    #[Test]
    public function it_has_no_findings_for_a_valid_setting(): void
    {
        $entry = self::build([new WebsiteSettingRow('product_folder', 'object', null, '', self::createStub(DataObject\Folder::class))])['product_folder'];

        self::assertSame('', $entry['group']);
        self::assertSame('ObjectOf(Folder)', $entry['format']);
        self::assertSame('ok', $entry['status']);
        self::assertSame([], $entry['findings']);
    }
}
