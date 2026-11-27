<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Profiler;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\TracingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\WebsiteSettingsDataCollector;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Profiler\Profiler;
use Twig\Environment;

final class WebsiteSettingsDataCollectorTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    #[Test]
    #[ConfigureExtension('framework', ['profiler' => ['enabled' => true, 'collect' => false]])]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class]])]
    public function it_collects_the_reads_and_writes(): void
    {
        self::bootKernel();
        $writer = self::service('test.website_setting_writer', WebsiteSettingWriter::class);
        $reader = self::service('test.website_setting_reader', WebsiteSettingReader::class);

        $writer->save(new WebsiteSetting(new Identifier(ShopSetting::MaxItems, null, null), Data::text('10')));
        $line = __LINE__ + 1;
        $reader->get(ShopSetting::MaxItems, new IntValue());
        try {
            $writer->save(new WebsiteSetting(new Identifier(ShopSetting::MaxItems, null, null), Data::text('many')));
        } catch (InvalidWebsiteSetting) {
        }

        $collector = self::collector();
        $collector->lateCollect();

        // the absolute path, since the test is outside of the project dir of the test app
        self::assertSame(
            [['max_items', 'get(IntValue)', '10', __FILE__ . ':' . $line]],
            array_map(static fn (array $read): array => [$read['name'], $read['getter'], $read['value'], $read['caller']], $collector->getReads()),
        );
        self::assertSame(
            [['add', 'max_items', true], ['update', 'max_items', false]],
            array_map(static fn (array $write): array => [$write['action'], $write['name'], $write['completed']], $collector->getWrites()),
        );
        self::assertStringStartsWith(__FILE__ . ':', (string) $collector->getWrites()[0]['caller']);
    }

    #[Test]
    #[ConfigureExtension('framework', ['profiler' => ['enabled' => true, 'collect' => false]])]
    public function it_shows_the_template_and_line_of_a_read_in_twig(): void
    {
        self::bootKernel();
        $twig = self::service('twig', Environment::class);
        $template = $twig->createTemplate("{# a comment #}\n<p>{{ reader.getString('shop_name') }}</p>", 'caller.html.twig');

        $template->render(['reader' => self::service('test.website_setting_reader', WebsiteSettingReader::class)]);

        $collector = self::collector();
        $collector->lateCollect();
        // Twig adds the hash of the source to the name of a template created from a string
        self::assertMatchesRegularExpression('/^caller\.html\.twig \(string template \w+\):2$/', (string) $collector->getReads()[0]['caller']);
    }

    #[Test]
    #[ConfigureExtension('framework', ['profiler' => ['enabled' => true, 'collect' => false]])]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class]])]
    public function it_renders_the_panel(): void
    {
        self::bootKernel();
        $reader = self::service('test.website_setting_reader', WebsiteSettingReader::class);
        $reader->getString(ShopSetting::ShopName);
        try {
            $reader->getBool(ShopSetting::ShopName);
        } catch (\Throwable) {
        }
        $collector = self::collector();
        $collector->lateCollect();

        $template = self::service('twig', Environment::class)->load(WebsiteSettingsDataCollector::TEMPLATE);
        $context = ['collector' => $collector, 'token' => 'abc', 'name' => WebsiteSettingsDataCollector::NAME, 'profiler_url' => '/_profiler/abc'];

        self::assertStringContainsString('Website Settings', $template->renderBlock('menu', $context));
        $panel = $template->renderBlock('panel', $context);
        self::assertStringContainsString('shop_name', $panel);
        self::assertStringContainsString('The name of the shop.', $panel);
        self::assertStringContainsString('Rejected: ', $panel);
        // without a link, which needs the routes of the profiler
        self::assertStringContainsString('sf-toolbar-status-red', $template->renderBlock('toolbar', ['profiler_url' => null] + $context));
    }

    #[Test]
    #[ConfigureExtension('framework', ['profiler' => ['enabled' => false]])]
    public function it_traces_nothing_without_a_profiler(): void
    {
        self::bootKernel();

        self::assertNotInstanceOf(TracingWebsiteSettingReader::class, self::service('test.website_setting_reader', WebsiteSettingReader::class));
    }

    private static function collector(): WebsiteSettingsDataCollector
    {
        $collector = self::service('profiler', Profiler::class)->get(WebsiteSettingsDataCollector::NAME);
        self::assertInstanceOf(WebsiteSettingsDataCollector::class, $collector);

        return $collector;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function service(string $id, string $class): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
