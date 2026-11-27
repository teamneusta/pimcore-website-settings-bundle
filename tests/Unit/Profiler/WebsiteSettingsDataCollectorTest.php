<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\TracingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\WebsiteSettingsDataCollector;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\WebsiteSettingTrace;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\InMemoryWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Profiler\RestrictedSetting;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\Document\Page;
use Pimcore\Model\WebsiteSetting;
use Symfony\Component\Translation\IdentityTranslator;

final class WebsiteSettingsDataCollectorTest extends TestCase
{
    private WebsiteSettingTrace $trace;
    private InMemoryWebsiteSettingReader $settings;
    private TracingWebsiteSettingReader $reader;

    #[\Override]
    protected function setUp(): void
    {
        $this->trace = new WebsiteSettingTrace(\dirname(__DIR__, 3));
        $this->settings = new InMemoryWebsiteSettingReader([ShopSetting::class, ListingSetting::class]);
        $this->reader = new TracingWebsiteSettingReader($this->settings, $this->trace);
    }

    private function collector(bool $restrictEnvironments = true): WebsiteSettingsDataCollector
    {
        return new WebsiteSettingsDataCollector(
            $this->trace,
            new SettingCatalog([ShopSetting::class, ListingSetting::class]),
            new IdentityTranslator(),
            'dev',
            $restrictEnvironments,
        );
    }

    #[Test]
    public function it_groups_the_reads_by_setting(): void
    {
        $this->settings->set(ShopSetting::ShopName, 'Shop', 'de');
        $this->reader->getString(ShopSetting::ShopName, 'de');
        $this->reader->getString(ShopSetting::ShopName, 'de');
        $this->reader->get(ListingSetting::PageSize, new IntValue());

        $collector = $this->collector();
        $collector->lateCollect();

        self::assertSame(3, $collector->getReadCount());
        self::assertSame(
            [
                ['shop_name', 'The name of the shop.', 'text', 2],
                ['page_size', 'The number of products per page.', 'text, IntValue', 1],
            ],
            array_map(
                static fn (array $setting): array => [$setting['name'], $setting['description'], $setting['declared'], $setting['count']],
                $collector->getSettings(),
            ),
        );
    }

    #[Test]
    public function it_points_out_a_setting_read_again_at_the_same_place(): void
    {
        $this->settings->set(ShopSetting::ShopName, 'Shop', 'de');
        foreach (['de', 'de', 'en'] as $language) {
            $this->reader->getString(ShopSetting::ShopName, $language);
        }
        $this->reader->getString(ShopSetting::ShopName, 'de');

        $collector = $this->collector();
        $collector->lateCollect();

        self::assertSame(
            [[], ['Read more than once at the same place, e.g. in a loop.'], [], []],
            array_map(
                static fn (array $read): array => array_values(array_filter(
                    array_column($read['notes'], 'text'),
                    static fn (string $text): bool => str_contains($text, 'same place'),
                )),
                $collector->getReads(),
            ),
        );
    }

    #[Test]
    public function it_names_the_default_read_instead_of_a_restricted_setting(): void
    {
        $trace = new WebsiteSettingTrace(\dirname(__DIR__, 3));
        $reader = new TracingWebsiteSettingReader(new InMemoryWebsiteSettingReader([RestrictedSetting::class]), $trace);
        $reader->getString(RestrictedSetting::TrackingId);

        $collector = new WebsiteSettingsDataCollector($trace, new SettingCatalog([RestrictedSetting::class]), new IdentityTranslator(), 'dev', true);
        $collector->lateCollect();

        self::assertSame(
            ['Ignored in the environment "dev", it is only active in: prod. Its default "none" is read instead.'],
            array_column($collector->getReads()[0]['notes'], 'text'),
        );
    }

    #[Test]
    #[IgnoreDeprecations]
    public function it_gives_hints_from_the_descriptions(): void
    {
        $this->reader->getBool(ShopSetting::MaintenanceMode);
        $this->reader->get(ShopSetting::MaxItems, new IntValue());
        $this->reader->getBool(ListingSetting::LegacyTeaser);
        $this->reader->getString('undescribed');
        try {
            $this->reader->getBool(ShopSetting::ShopName);
        } catch (\Throwable) {
        }

        $collector = $this->collector();
        $collector->lateCollect();

        self::assertSame(
            [
                ['maintenance_mode', 'info', ['info: Ignored in the environment "dev", it is only active in: prod.']],
                ['max_items', 'error', ['error: Required, but no value is stored.']],
                ['legacy_teaser', 'warning', ['warning: Deprecated: Use the teaser of the category instead.', 'info: Has the default false, used if no value or an empty text is stored.']],
                ['undescribed', 'warning', ['info: Not described.', 'warning: No value stored.']],
                ['shop_name', 'error', [\sprintf('error: Rejected: %s', $collector->getReads()[4]['error'])]],
            ],
            array_map(
                static fn (array $read): array => [
                    $read['name'],
                    $read['level'],
                    array_map(static fn (array $note): string => $note['level'] . ': ' . $note['text'], $read['notes']),
                ],
                $collector->getReads(),
            ),
        );
        self::assertSame(2, $collector->getErrorCount());
        self::assertSame(2, $collector->getWarningCount());
    }

    #[Test]
    public function it_gives_no_restriction_hint_if_the_restriction_is_disabled(): void
    {
        $this->reader->getBool(ShopSetting::MaintenanceMode);

        $collector = $this->collector(restrictEnvironments: false);
        $collector->lateCollect();

        self::assertSame([['level' => 'warning', 'text' => 'No value stored.']], $collector->getReads()[0]['notes']);
    }

    #[Test]
    public function it_counts_a_write_that_did_not_complete_as_an_error(): void
    {
        $setting = new WebsiteSetting();
        $setting->setValues(['name' => 'max_items', 'type' => 'text', 'data' => 'many']);
        $this->trace->startWrite($setting, 'add');

        $collector = $this->collector();
        $collector->lateCollect();

        self::assertSame(1, $collector->getWriteCount());
        self::assertSame('error', $collector->getWrites()[0]['level']);
        self::assertSame(1, $collector->getErrorCount());
    }

    #[Test]
    public function it_keeps_no_element_in_the_profile(): void
    {
        $page = new Page();
        $page->setId(12);
        $page->setPath('/en/');
        $page->setKey('home');
        $this->settings->set('home', $page);
        $this->reader->getDocument('home');

        $collector = $this->collector();
        $collector->lateCollect();
        $serialized = serialize($collector);

        self::assertStringNotContainsString(Page::class . '"', $serialized);
        $unserialized = unserialize($serialized);
        self::assertInstanceOf(WebsiteSettingsDataCollector::class, $unserialized);
        self::assertSame($collector->getReads(), $unserialized->getReads());
        self::assertSame('Page · #12 · /en/home', $unserialized->getReads()[0]['value']);
        self::assertSame(Page::class . ' · #12 · /en/home', $unserialized->getReads()[0]['fullValue']);
    }

    #[Test]
    public function it_forgets_the_trace_on_reset(): void
    {
        $this->reader->getBool('flag');
        $collector = $this->collector();
        $collector->lateCollect();

        $collector->reset();
        $collector->lateCollect();

        self::assertSame(0, $collector->getReadCount());
        self::assertSame([], $collector->getReads());
    }
}
