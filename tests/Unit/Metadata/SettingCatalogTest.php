<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Metadata;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidSettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\DuplicateSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\IntBackedSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\SettingWithoutAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\UndescribedSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\StringBackedSettingName;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SettingCatalogTest extends TestCase
{
    #[Test]
    public function all_returns_the_cases_of_the_configured_enums(): void
    {
        self::assertSame(ShopSetting::cases(), (new SettingCatalog([ShopSetting::class]))->all());
    }

    #[Test]
    public function all_is_empty_without_enums(): void
    {
        self::assertSame([], (new SettingCatalog([]))->all());
    }

    #[Test]
    public function find_looks_up_a_name(): void
    {
        self::assertSame(ShopSetting::MaxItems, (new SettingCatalog([ShopSetting::class]))->find('max_items'));
    }

    #[Test]
    public function find_looks_up_the_value_of_another_enum(): void
    {
        self::assertSame(ShopSetting::ShopName, (new SettingCatalog([ShopSetting::class]))->find(StringBackedSettingName::ShopName));
    }

    #[Test]
    public function find_returns_null_for_an_unknown_name(): void
    {
        self::assertNull((new SettingCatalog([ShopSetting::class]))->find('unknown'));
    }

    #[Test]
    public function find_looks_up_a_case_of_an_enum_that_is_not_configured_by_its_value(): void
    {
        $catalog = new SettingCatalog([ShopSetting::class]);

        self::assertSame(ShopSetting::ShopName, $catalog->find(DuplicateSetting::ShopName));
        // not validated, so its broken description must not be used
        self::assertNull($catalog->find(SettingWithoutAttribute::Foo));
    }

    #[Test]
    public function it_rejects_an_enum_without_the_interface(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage(\sprintf('The website setting enum "%s" must be an enum implementing', UndescribedSetting::class));

        (new SettingCatalog([UndescribedSetting::class]))->all();
    }

    #[Test]
    public function it_rejects_a_missing_class(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage('The website setting enum "App\DoesNotExist" must be an enum implementing');

        (new SettingCatalog(['App\DoesNotExist']))->find('foo');
    }

    #[Test]
    public function it_rejects_an_int_backed_enum(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage(\sprintf('The website setting enum "%s" must be backed by string.', IntBackedSetting::class));

        (new SettingCatalog([IntBackedSetting::class]))->all();
    }

    #[Test]
    public function it_rejects_a_name_used_twice(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage(\sprintf(
            'The website setting name "shop_name" is used by both "%s::ShopName" and "%s::ShopName".',
            ShopSetting::class,
            DuplicateSetting::class,
        ));

        (new SettingCatalog([ShopSetting::class, DuplicateSetting::class]))->all();
    }
}
