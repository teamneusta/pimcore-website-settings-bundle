<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\RowAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\ValidateOnSaveListener;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Event\Model\WebsiteSettingEvent;
use Pimcore\Model\WebsiteSetting;

final class ValidateOnSaveListenerTest extends TestCase
{
    private static function save(string $name, string $type, mixed $data, string $language = ''): void
    {
        $setting = new WebsiteSetting();
        $setting->setName($name);
        $setting->setType($type);
        $setting->setData($data);
        $setting->setLanguage($language);

        (new ValidateOnSaveListener(new SettingCatalog([ShopSetting::class]), new RowAuditor('test')))(new WebsiteSettingEvent($setting));
    }

    /**
     * @return iterable<string, array{string, string, mixed, string, string}>
     */
    public static function invalidSettings(): iterable
    {
        yield 'invalid value' => ['max_items', 'text', 'many', '', 'The website setting "max_items" cannot be saved: has an invalid value: Expected an integer.'];
        yield 'wrong type' => ['max_items', 'bool', '1', '', 'The website setting "max_items" cannot be saved: has the type "bool", but "text" is expected.'];
        yield 'outside of its environments' => ['maintenance_mode', 'bool', '1', '', 'The website setting "maintenance_mode" cannot be saved: is active, but only allowed in the environments "prod" (this is "test").'];
        yield 'language of a setting that is not localized' => ['max_items', 'text', '42', 'de', 'The website setting "max_items" cannot be saved: has a value (language "de"), but is not marked as localized, so templates do not read it.'];
        yield 'with its scope' => ['shop_name', 'document', '', 'de', 'The website setting "shop_name" cannot be saved: has the type "document" (language "de"), but "text" is expected.'];
    }

    #[Test]
    #[DataProvider('invalidSettings')]
    public function it_rejects_a_setting_with_an_error(string $name, string $type, mixed $data, string $language, string $message): void
    {
        try {
            self::save($name, $type, $data, $language);
            self::fail('The setting was not rejected.');
        } catch (InvalidWebsiteSetting $exception) {
            self::assertSame($message, $exception->getMessage());
        }
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: mixed, 3?: string}>
     */
    public static function acceptedSettings(): iterable
    {
        yield 'valid value' => ['max_items', 'text', '42'];
        yield 'empty value of a required setting, the backend creates a setting before its value' => ['max_items', 'text', null];
        yield 'inactive outside of its environments' => ['maintenance_mode', 'bool', ''];
        yield 'undescribed setting' => ['unknown', 'document', 'anything'];
        yield 'language of a localized setting' => ['shop_name', 'text', 'Laden', 'de'];
        yield 'language of an undescribed setting' => ['unknown', 'text', 'Hallo', 'de'];
    }

    #[Test]
    #[DataProvider('acceptedSettings')]
    public function it_accepts_a_setting_without_an_error(string $name, string $type, mixed $data, string $language = ''): void
    {
        $this->expectNotToPerformAssertions();

        self::save($name, $type, $data, $language);
    }
}
