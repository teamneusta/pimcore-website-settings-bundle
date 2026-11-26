<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Reader\Decorator;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\GetterMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\GetterVerifyingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReadEvent;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class ReaderDecoratorsTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class], 'verify_getters' => true])]
    public function the_getter_verification_is_the_outermost_decorator(): void
    {
        self::assertInstanceOf(GetterVerifyingWebsiteSettingReader::class, self::reader());

        $this->expectException(GetterMismatch::class);

        self::reader()->getString(ShopSetting::MaintenanceMode);
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ListingSetting::class]])]
    public function the_reader_returns_the_default_of_a_missing_setting(): void
    {
        $values = self::listen();

        self::assertSame(20, self::reader()->get(ListingSetting::PageSize, new IntValue()));
        self::assertSame([20], $values->getArrayCopy());
    }

    #[Test]
    // stores a value outside of its environments, which saving would reject
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class], 'validate_on_save' => false])]
    public function a_setting_is_ignored_outside_of_its_environments(): void
    {
        self::save(ShopSetting::MaintenanceMode, Data::bool(true));

        // the test kernel runs in the "test" environment, the setting is restricted to "prod"
        self::assertNull(self::reader()->getBool(ShopSetting::MaintenanceMode));
    }

    #[Test]
    // stores a value outside of its environments, which saving would reject
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class], 'validate_on_save' => false])]
    public function the_event_carries_the_restricted_value(): void
    {
        self::save(ShopSetting::MaintenanceMode, Data::bool(true));
        $values = self::listen();

        self::reader()->getBool(ShopSetting::MaintenanceMode);

        self::assertSame([null], $values->getArrayCopy());
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class]])]
    public function the_event_is_dispatched_for_every_read(): void
    {
        self::save(ShopSetting::ShopName, Data::text('Foo Shop'));
        $values = self::listen();

        self::reader()->getString(ShopSetting::ShopName);
        self::reader()->getString('unknown');

        self::assertSame(['Foo Shop', null], $values->getArrayCopy());
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', [
        'enums' => [ShopSetting::class],
        'verify_getters' => false,
        'restrict_environments' => false,
        'events' => false,
        'validate_on_save' => false,
    ])]
    public function the_decorators_can_be_disabled(): void
    {
        self::save(ShopSetting::MaintenanceMode, Data::bool(true));
        $values = self::listen();

        self::assertTrue(self::reader()->getBool(ShopSetting::MaintenanceMode));
        self::assertSame([], $values->getArrayCopy());
    }

    private static function reader(): WebsiteSettingReader
    {
        $reader = self::getContainer()->get('test.website_setting_reader');
        self::assertInstanceOf(WebsiteSettingReader::class, $reader);

        return $reader;
    }

    private static function save(ShopSetting $setting, Data $data): void
    {
        $writer = self::getContainer()->get('test.website_setting_writer');
        self::assertInstanceOf(WebsiteSettingWriter::class, $writer);

        $writer->save(new WebsiteSetting(new Identifier($setting, null, null), $data));
    }

    /**
     * @return \ArrayObject<int, mixed> the values of the dispatched events
     */
    private static function listen(): \ArrayObject
    {
        $values = new \ArrayObject();
        $eventDispatcher = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $eventDispatcher);
        $eventDispatcher->addListener(WebsiteSettingReadEvent::class, static function (WebsiteSettingReadEvent $event) use ($values): void {
            $values[] = $event->value;
        });

        return $values;
    }
}
