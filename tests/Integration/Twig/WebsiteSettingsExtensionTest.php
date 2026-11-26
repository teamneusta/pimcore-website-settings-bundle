<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Twig;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Localization\LocaleServiceInterface;
use Pimcore\Test\KernelTestCase;
use Twig\Environment;

#[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class, ListingSetting::class]])]
final class WebsiteSettingsExtensionTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    #[\Override]
    protected function setUp(): void
    {
        self::bootKernel();
    }

    #[Test]
    public function templates_read_described_settings_with_get(): void
    {
        self::save(ShopSetting::MaxItems, Data::text('42'));

        self::assertSame('42 20', self::render("{{ website_settings().get('max_items') }} {{ website_settings().get('page_size') }}"));
    }

    #[Test]
    public function templates_read_in_the_current_language(): void
    {
        self::save(ShopSetting::ShopName, Data::text('Foo Shop'));
        self::save(ShopSetting::ShopName, Data::text('Foo Laden'), 'de');

        $localeService = self::getContainer()->get(LocaleServiceInterface::class);
        self::assertInstanceOf(LocaleServiceInterface::class, $localeService);
        $localeService->setLocale('de');

        self::assertSame('Foo Laden Foo Shop', self::render("{{ website_settings().get('shop_name') }} {{ website_settings().string('shop_name', 'en') }}"));
    }

    private static function save(ShopSetting $setting, Data $data, ?string $language = null): void
    {
        $writer = self::getContainer()->get('test.website_setting_writer');
        self::assertInstanceOf(WebsiteSettingWriter::class, $writer);

        $writer->save(new WebsiteSetting(new Identifier($setting, null, $language), $data));
    }

    private static function render(string $template): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate($template)->render();
    }
}
