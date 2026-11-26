<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Metadata;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidSettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\DuplicateSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;

final class SettingCatalogTest extends KernelTestCase
{
    use ConfigurableKernel;

    #[Test]
    public function it_is_empty_without_configuration(): void
    {
        self::assertSame([], self::catalog()->all());
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class], 'environments' => ['dev', 'test', 'prod']])]
    public function it_finds_the_settings_of_the_configured_enums(): void
    {
        self::assertSame(ShopSetting::MaxItems, self::catalog()->find('max_items'));
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class, DuplicateSetting::class]])]
    public function the_container_cannot_be_built_with_invalid_enums(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage('The website setting name "shop_name" is used by both');

        self::bootKernel();
    }

    private static function catalog(): SettingCatalog
    {
        $catalog = self::getContainer()->get('test.setting_catalog');
        self::assertInstanceOf(SettingCatalog::class, $catalog);

        return $catalog;
    }
}
