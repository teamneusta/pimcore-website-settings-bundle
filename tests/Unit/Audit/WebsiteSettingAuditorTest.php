<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\Finding;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\RowAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingRow;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryStoredSettings;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject;

final class WebsiteSettingAuditorTest extends TestCase
{
    /**
     * @param list<WebsiteSettingRow> $rows
     * @param list<string>            $languages
     *
     * @return list<Finding>
     */
    private static function audit(array $rows, array $languages = ['en'], string $environment = 'prod'): array
    {
        return (new WebsiteSettingAuditor(
            new SettingCatalog([ShopSetting::class]),
            new InMemoryStoredSettings($rows, $languages),
            new RowAuditor($environment),
        ))->audit();
    }

    /**
     * @param list<WebsiteSettingRow> $rows
     * @param list<string>            $languages
     *
     * @return list<string> the findings of the setting as "severity: message"
     */
    private static function findingsOf(ShopSetting $setting, array $rows, array $languages = ['en'], string $environment = 'prod'): array
    {
        return array_values(array_map(
            static fn (Finding $finding): string => $finding->severity->value . ': ' . $finding->message,
            array_filter(self::audit($rows, $languages, $environment), static fn (Finding $finding): bool => $setting->value === $finding->setting),
        ));
    }

    private static function row(ShopSetting|string $name, string $type, mixed $value, ?int $siteId = null, string $language = ''): WebsiteSettingRow
    {
        return new WebsiteSettingRow($name instanceof ShopSetting ? $name->value : $name, $type, $siteId, $language, $value);
    }

    /**
     * @return list<WebsiteSettingRow> valid rows for all settings of ShopSetting
     */
    private static function validRows(): array
    {
        return [
            self::row(ShopSetting::MaintenanceMode, 'bool', false),
            self::row(ShopSetting::ShopName, 'text', 'Foo Shop'),
            self::row(ShopSetting::MaxItems, 'text', '42'),
            self::row(ShopSetting::ProductFolder, 'object', self::createStub(DataObject\Folder::class)),
        ];
    }

    #[Test]
    public function it_finds_nothing_in_valid_settings(): void
    {
        self::assertSame([], self::audit(self::validRows()));
    }

    #[Test]
    public function it_reports_missing_settings_in_the_order_of_the_catalog(): void
    {
        self::assertEquals([
            Finding::warning('maintenance_mode', 'Is not stored, the fallback applies.'),
            Finding::warning('shop_name', 'Is not stored, the fallback applies.'),
            Finding::error('max_items', 'Is required, but not stored.'),
            Finding::warning('product_folder', 'Is not stored, the fallback applies.'),
        ], self::audit([]));
    }

    #[Test]
    public function it_reports_the_default_of_a_missing_setting_and_a_stored_deprecated_one(): void
    {
        $findings = (new WebsiteSettingAuditor(
            new SettingCatalog([ListingSetting::class]),
            new InMemoryStoredSettings([self::row('legacy_teaser', 'bool', true)]),
            new RowAuditor('prod'),
        ))->audit();

        self::assertEquals([
            Finding::warning('page_size', 'Is not stored, the default "20" applies.'),
            Finding::warning('legacy_teaser', 'Is deprecated, but still stored: Use the teaser of the category instead.'),
        ], $findings);
    }

    #[Test]
    public function it_reports_a_stored_setting_without_description(): void
    {
        self::assertEquals(
            [Finding::warning('unknown', 'Is stored, but not described.')],
            self::audit([...self::validRows(), self::row('unknown', 'text', 'foo')]),
        );
    }

    #[Test]
    public function it_reports_another_type(): void
    {
        self::assertSame(
            ['error: Has the type "text", but "bool" is expected.'],
            self::findingsOf(ShopSetting::MaintenanceMode, [self::row(ShopSetting::MaintenanceMode, 'text', '1')]),
        );
    }

    #[Test]
    public function it_reports_a_setting_active_outside_of_its_environments(): void
    {
        self::assertSame(
            ['error: Is active, but only allowed in the environments "prod" (this is "dev").'],
            self::findingsOf(ShopSetting::MaintenanceMode, [self::row(ShopSetting::MaintenanceMode, 'bool', true)], environment: 'dev'),
        );
        self::assertSame(
            [],
            self::findingsOf(ShopSetting::MaintenanceMode, [self::row(ShopSetting::MaintenanceMode, 'bool', false)], environment: 'dev'),
        );
    }

    #[Test]
    public function it_reports_an_empty_value(): void
    {
        self::assertSame(
            ['warning: Has an empty value.'],
            self::findingsOf(ShopSetting::ShopName, [self::row(ShopSetting::ShopName, 'text', '')]),
        );
        self::assertSame(
            ['error: Has an empty value.'],
            self::findingsOf(ShopSetting::MaxItems, [self::row(ShopSetting::MaxItems, 'text', '')]),
        );
        self::assertSame(
            ['warning: References no element, it is empty or was deleted.'],
            self::findingsOf(ShopSetting::ProductFolder, [self::row(ShopSetting::ProductFolder, 'object', null)]),
        );
    }

    #[Test]
    public function it_reports_a_value_invalid_for_the_format(): void
    {
        self::assertSame(
            ['error: Has an invalid value: Expected an integer.'],
            self::findingsOf(ShopSetting::MaxItems, [self::row(ShopSetting::MaxItems, 'text', '4.2')]),
        );
        self::assertCount(
            1,
            self::findingsOf(ShopSetting::ProductFolder, [self::row(ShopSetting::ProductFolder, 'object', self::createStub(DataObject\Concrete::class))]),
        );
    }

    #[Test]
    public function it_reports_site_values_of_a_setting_that_is_not_site_specific(): void
    {
        self::assertSame(
            ['warning: Has values for the sites 1, 3, but is not marked as site-specific.'],
            self::findingsOf(ShopSetting::MaxItems, [
                self::row(ShopSetting::MaxItems, 'text', '42'),
                self::row(ShopSetting::MaxItems, 'text', '7', siteId: 3),
                self::row(ShopSetting::MaxItems, 'text', '8', siteId: 1),
            ]),
        );
    }

    #[Test]
    public function it_reports_a_site_specific_setting_without_global_value(): void
    {
        $folder = self::createStub(DataObject\Folder::class);

        self::assertSame(
            ['warning: Has no value for all sites, so sites without an own value get none.'],
            self::findingsOf(ShopSetting::ProductFolder, [self::row(ShopSetting::ProductFolder, 'object', $folder, siteId: 3)]),
        );
        self::assertSame([], self::findingsOf(ShopSetting::ProductFolder, [
            self::row(ShopSetting::ProductFolder, 'object', $folder),
            self::row(ShopSetting::ProductFolder, 'object', $folder, siteId: 3),
        ]));
    }

    #[Test]
    public function it_reports_language_values_of_a_setting_that_is_not_localized(): void
    {
        self::assertSame(
            ['error: Has a value (language "de"), but is not marked as localized, so templates do not read it.'],
            self::findingsOf(ShopSetting::MaxItems, [self::row(ShopSetting::MaxItems, 'text', '42', language: 'de')]),
        );
    }

    #[Test]
    public function it_reports_languages_without_value_of_a_localized_setting(): void
    {
        self::assertSame(
            ['warning: Has no value (language "de"), it is empty there.'],
            self::findingsOf(ShopSetting::ShopName, [self::row(ShopSetting::ShopName, 'text', 'Foo Shop', language: 'en')], ['en', 'de']),
        );
    }

    #[Test]
    public function a_value_for_all_languages_covers_every_language(): void
    {
        self::assertSame([], self::findingsOf(ShopSetting::ShopName, [
            self::row(ShopSetting::ShopName, 'text', 'Foo Shop'),
            self::row(ShopSetting::ShopName, 'text', 'Foo Laden', language: 'de'),
        ], ['en', 'de']));
    }

    #[Test]
    public function a_site_falls_back_to_the_global_values_per_language(): void
    {
        self::assertSame(
            [
                'warning: Has values for the sites 3, but is not marked as site-specific.',
                'warning: Has no value (language "de"), it is empty there.',
            ],
            self::findingsOf(ShopSetting::ShopName, [
                self::row(ShopSetting::ShopName, 'text', 'Foo Shop', language: 'en'),
                self::row(ShopSetting::ShopName, 'text', 'Foo Laden', siteId: 3, language: 'de'),
            ], ['en', 'de']),
        );
    }

    #[Test]
    public function it_names_site_and_language_of_a_row(): void
    {
        self::assertSame(
            ['error: Has the type "bool" (site 3, language "de"), but "text" is expected.'],
            \array_slice(self::findingsOf(ShopSetting::ShopName, [
                self::row(ShopSetting::ShopName, 'text', 'Shop'),
                self::row(ShopSetting::ShopName, 'bool', true, siteId: 3, language: 'de'),
            ]), 0, 1),
        );
    }
}
