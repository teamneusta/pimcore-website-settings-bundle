<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\GetterMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DateValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\EnumValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\TracingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\WebsiteSettingTrace;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\InMemoryWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\IntBackedSettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\ListLayout;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Profiler\BundleBackedProjectReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\CurrentLanguage;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\WebsiteSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\WebsiteSettingsExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\Document\Page;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TracingWebsiteSettingReaderTest extends TestCase
{
    private WebsiteSettingTrace $trace;
    private InMemoryWebsiteSettingReader $settings;
    private TracingWebsiteSettingReader $reader;

    #[\Override]
    protected function setUp(): void
    {
        $this->trace = new WebsiteSettingTrace(\dirname(__DIR__, 3));
        $this->settings = new InMemoryWebsiteSettingReader([ListingSetting::class]);
        $this->reader = new TracingWebsiteSettingReader($this->settings, $this->trace);
    }

    #[Test]
    public function it_records_a_read_with_its_value_and_caller(): void
    {
        $this->settings->set('shop_name', 'Shop', 'de', 3);

        $line = __LINE__ + 1;
        self::assertSame('Shop', $this->reader->getString('shop_name', 'de', 3, 'en'));

        self::assertSame([[
            'name' => 'shop_name',
            'getter' => 'getString',
            'language' => 'de',
            'siteId' => 3,
            'fallbackLanguage' => 'en',
            'value' => '"Shop"',
            'fullValue' => null,
            'error' => null,
            'caller' => 'tests/Unit/Profiler/TracingWebsiteSettingReaderTest.php:' . $line,
        ]], $this->trace->reads());
    }

    #[Test]
    public function it_records_the_format_and_a_short_text_of_the_value(): void
    {
        $page = new Page();
        $page->setId(12);
        $page->setPath('/en/');
        $page->setKey('home');
        $this->settings
            ->set(ListingSetting::PageSize, '20')
            ->set('ids', '1,2')
            ->set('since', '2026-11-27')
            ->set('layout', 'grid')
            ->set('home', $page)
            ->set('missing', null);

        $this->reader->get(ListingSetting::PageSize, new IntValue());
        $this->reader->get('ids', new IntList());
        $this->reader->get('since', new DateValue('Y-m-d'));
        $this->reader->get('layout', new EnumValue(ListLayout::class));
        $this->reader->getDocument('home');
        $this->reader->getBool('missing');

        self::assertSame(
            [
                ['page_size', 'get(IntValue)', '20', null],
                ['ids', 'get(IntList(","))', '[1, 2]', null],
                ['since', 'get(DateValue("Y-m-d"))', (new DateValue('Y-m-d'))->convert('2026-11-27')->format(\DATE_ATOM), null],
                ['layout', 'get(EnumValue(ListLayout))', 'ListLayout::Grid', ListLayout::class . '::Grid'],
                ['home', 'getDocument', 'Page · #12 · /en/home', Page::class . ' · #12 · /en/home'],
                ['missing', 'getBool', 'null', null],
            ],
            array_map(static fn (array $read): array => [$read['name'], $read['getter'], $read['value'], $read['fullValue']], $this->trace->reads()),
        );
    }

    #[Test]
    public function it_shows_the_caller_of_a_project_reader_marked_on_its_interface(): void
    {
        $projectReader = new BundleBackedProjectReader($this->reader);

        $line = __LINE__ + 1;
        $projectReader->isEnabled('flag');
        $projectReader->unmarked('flag');

        $callers = array_column($this->trace->reads(), 'caller');
        self::assertSame('tests/Unit/Profiler/TracingWebsiteSettingReaderTest.php:' . $line, $callers[0]);
        self::assertStringStartsWith('tests/Fixtures/Profiler/BundleBackedProjectReader.php:', (string) $callers[1]);
    }

    #[Test]
    public function it_shows_the_template_that_renders_a_read(): void
    {
        $twig = new Environment(new ArrayLoader(['page.html.twig' => <<<'TWIG'
            {{ reader.isEnabled('flag') }}
            {{ reader.unmarked('flag') }}
            TWIG]));

        $twig->render('page.html.twig', ['reader' => new BundleBackedProjectReader($this->reader)]);

        $callers = array_column($this->trace->reads(), 'caller');
        self::assertSame('page.html.twig:1', $callers[0]);
        self::assertMatchesRegularExpression('#^page\.html\.twig:2 \(via tests/Fixtures/Profiler/BundleBackedProjectReader\.php:\d+\)$#', (string) $callers[1]);
    }

    #[Test]
    public function it_shows_the_template_for_a_read_with_the_twig_function(): void
    {
        $this->settings->set(ListingSetting::PageSize, '20');
        $currentLanguage = self::createStub(CurrentLanguage::class);
        $websiteSettings = new WebsiteSettings($this->reader, new SettingCatalog([ListingSetting::class]), $currentLanguage);
        $twig = new Environment(new ArrayLoader(['page.html.twig' => <<<'TWIG'
            {{ website_settings().get('page_size') }}
            {{ website_settings().string('page_size') }}
            TWIG]));
        $twig->addExtension(new WebsiteSettingsExtension($websiteSettings));

        $twig->render('page.html.twig');

        self::assertSame(['page.html.twig:1', 'page.html.twig:2'], array_column($this->trace->reads(), 'caller'));
    }

    #[Test]
    public function it_records_a_rejected_read_and_rethrows(): void
    {
        try {
            $this->reader->getBool(ListingSetting::PageSize);
            self::fail('The read was not rejected.');
        } catch (\Throwable $exception) {
            self::assertInstanceOf(GetterMismatch::class, $exception);
        }

        $read = $this->trace->reads()[0];
        self::assertNull($read['value']);
        self::assertSame(GetterMismatch::class . ': ' . $exception->getMessage(), $read['error']);
    }

    #[Test]
    public function it_records_nothing_for_an_int_backed_name(): void
    {
        try {
            $this->reader->getBool(IntBackedSettingName::ShopName);
            self::fail('The int-backed name was not rejected.');
        } catch (\InvalidArgumentException) {
        }

        self::assertSame([], $this->trace->reads());
        self::assertSame(0, $this->trace->readCount());
    }

    #[Test]
    public function it_counts_but_does_not_keep_the_reads_beyond_the_limit(): void
    {
        for ($i = 0; $i <= WebsiteSettingTrace::LIMIT; ++$i) {
            $this->reader->getBool('flag');
        }

        self::assertCount(WebsiteSettingTrace::LIMIT, $this->trace->reads());
        self::assertSame(WebsiteSettingTrace::LIMIT + 1, $this->trace->readCount());
    }
}
