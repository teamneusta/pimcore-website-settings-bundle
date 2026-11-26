<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Metadata;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\SettingWithoutAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSettingGroup;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\WithoutCacheTag;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DescribedByAttributeTest extends TestCase
{
    #[Test]
    public function it_reads_the_metadata_from_the_attribute(): void
    {
        $metadata = ShopSetting::MaxItems->metadata();

        self::assertSame(Type::Text, $metadata->type);
        self::assertEquals(new IntValue(), $metadata->format);
        self::assertSame(ShopSettingGroup::Catalog, $metadata->group);
        self::assertTrue($metadata->required);
    }

    #[Test]
    public function it_reads_each_case_once(): void
    {
        self::assertSame(ShopSetting::ShopName->metadata(), ShopSetting::ShopName->metadata());
        self::assertNotSame(ShopSetting::ShopName->metadata(), ShopSetting::MaxItems->metadata());
    }

    #[Test]
    public function it_returns_an_attribute_of_the_project(): void
    {
        self::assertInstanceOf(WithoutCacheTag::class, ListingSetting::PageSize->attribute(WithoutCacheTag::class));
        self::assertSame(ListingSetting::PageSize->attribute(WithoutCacheTag::class), ListingSetting::PageSize->attribute(WithoutCacheTag::class));
        self::assertNull(ListingSetting::LegacyTeaser->attribute(WithoutCacheTag::class));
    }

    #[Test]
    public function it_throws_without_an_attribute(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(\sprintf('The website setting "%s::Foo" has no #[Setting] attribute.', SettingWithoutAttribute::class));

        SettingWithoutAttribute::Foo->metadata();
    }
}
