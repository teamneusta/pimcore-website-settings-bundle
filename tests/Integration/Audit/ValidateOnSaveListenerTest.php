<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Audit;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Model\WebsiteSetting as PimcoreWebsiteSetting;
use Pimcore\Test\KernelTestCase;

final class ValidateOnSaveListenerTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class]])]
    public function it_rejects_saving_an_invalid_setting_through_pimcore(): void
    {
        self::bootKernel();
        $setting = new PimcoreWebsiteSetting();
        $setting->setName(ShopSetting::MaxItems->value);
        $setting->setType('text');
        $setting->setData('many');

        try {
            $setting->save();
            self::fail('The setting was not rejected.');
        } catch (InvalidWebsiteSetting $exception) {
            self::assertSame('The website setting "max_items" cannot be saved: has an invalid value: Expected an integer.', $exception->getMessage());
        }

        self::assertFalse(self::writer()->exists(new Identifier(ShopSetting::MaxItems, null, null)));
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class]])]
    public function it_rejects_updating_a_setting_with_an_invalid_value(): void
    {
        self::bootKernel();
        self::writer()->save(new WebsiteSetting(new Identifier(ShopSetting::MaxItems, null, null), Data::text(null)));

        $this->expectException(InvalidWebsiteSetting::class);

        self::writer()->save(new WebsiteSetting(new Identifier(ShopSetting::MaxItems, null, null), Data::text('many')));
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class], 'validate_on_save' => false])]
    public function it_can_be_disabled(): void
    {
        self::bootKernel();

        self::writer()->save(new WebsiteSetting(new Identifier(ShopSetting::MaxItems, null, null), Data::text('many')));

        self::assertTrue(self::writer()->exists(new Identifier(ShopSetting::MaxItems, null, null)));
    }

    private static function writer(): WebsiteSettingWriter
    {
        $writer = self::getContainer()->get('test.website_setting_writer');
        self::assertInstanceOf(WebsiteSettingWriter::class, $writer);

        return $writer;
    }
}
