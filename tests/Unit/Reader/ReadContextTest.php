<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\FloatValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\WithoutCacheTag;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReadContextTest extends TestCase
{
    #[Test]
    public function it_returns_an_attribute_of_the_setting(): void
    {
        $context = new ReadContext('page_size', 'get', Type::Text, setting: ListingSetting::PageSize);

        self::assertInstanceOf(WithoutCacheTag::class, $context->attribute(WithoutCacheTag::class));
    }

    #[Test]
    public function it_returns_null_without_the_attribute(): void
    {
        $context = new ReadContext('legacy_teaser', 'getBool', Type::Bool, setting: ListingSetting::LegacyTeaser);

        self::assertNull($context->attribute(WithoutCacheTag::class));
    }

    #[Test]
    public function it_returns_null_without_a_description(): void
    {
        $context = new ReadContext('unknown', 'getString', Type::Text);

        self::assertNull($context->attribute(WithoutCacheTag::class));
    }

    #[Test]
    public function it_receives_the_default_if_it_reads_the_declared_type(): void
    {
        $declared = ListingSetting::PageSize->metadata();

        self::assertTrue((new ReadContext('page_size', 'getString', Type::Text))->receivesDefault($declared));
        self::assertTrue((new ReadContext('page_size', 'get', Type::Text, new FloatValue()))->receivesDefault($declared));
        self::assertFalse((new ReadContext('page_size', 'getBool', Type::Bool))->receivesDefault($declared));
    }

    #[Test]
    public function it_receives_no_default_if_none_is_declared(): void
    {
        self::assertFalse((new ReadContext('shop_name', 'getString', Type::Text))->receivesDefault(ShopSetting::ShopName->metadata()));
    }
}
