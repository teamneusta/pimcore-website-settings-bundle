<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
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
}
