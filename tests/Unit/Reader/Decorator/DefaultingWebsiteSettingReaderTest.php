<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\FloatValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\DefaultingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryWebsiteConfig;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DefaultingWebsiteSettingReaderTest extends TestCase
{
    /**
     * @param array<string, mixed> $values
     */
    private static function reader(array $values): DefaultingWebsiteSettingReader
    {
        return new DefaultingWebsiteSettingReader(
            new PimcoreWebsiteSettingReader(new InMemoryWebsiteConfig($values)),
            new SettingCatalog([ShopSetting::class, ListingSetting::class]),
        );
    }

    #[Test]
    public function it_returns_the_default_converted_by_the_format(): void
    {
        self::assertSame(20, self::reader([])->get(ListingSetting::PageSize, new IntValue()));
        self::assertSame(20.0, self::reader([])->get('page_size', new FloatValue()));
        self::assertSame('20', self::reader([])->getString(ListingSetting::PageSize));
    }

    #[Test]
    public function it_returns_the_default_for_an_empty_text(): void
    {
        self::assertSame(20, self::reader(['page_size' => ''])->get(ListingSetting::PageSize, new IntValue()));
        self::assertSame('20', self::reader(['page_size' => ''])->getString(ListingSetting::PageSize));
    }

    #[Test]
    public function it_keeps_an_empty_text_without_default(): void
    {
        self::assertSame('', self::reader(['shop_name' => ''])->getString(ShopSetting::ShopName));
    }

    #[Test]
    #[IgnoreDeprecations]
    public function it_returns_the_default_of_a_bool(): void
    {
        self::assertFalse(self::reader([])->getBool(ListingSetting::LegacyTeaser));
    }

    #[Test]
    public function it_prefers_the_stored_value(): void
    {
        self::assertSame(50, self::reader(['page_size' => '50'])->get(ListingSetting::PageSize, new IntValue()));
    }

    #[Test]
    public function it_returns_null_without_default(): void
    {
        self::assertNull(self::reader([])->getString(ShopSetting::ShopName));
        self::assertNull(self::reader([])->getString('unknown'));
    }

    #[Test]
    public function it_returns_no_default_to_a_getter_of_another_type(): void
    {
        self::assertNull(self::reader([])->getBool(ListingSetting::PageSize));
    }
}
