<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\EventDispatchingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReadEvent;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryWebsiteConfig;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class EventDispatchingWebsiteSettingReaderTest extends TestCase
{
    /**
     * @param array<string, mixed> $values
     */
    private static function reader(EventDispatcherInterface $eventDispatcher, array $values): EventDispatchingWebsiteSettingReader
    {
        return new EventDispatchingWebsiteSettingReader(
            new PimcoreWebsiteSettingReader(new InMemoryWebsiteConfig($values)),
            new SettingCatalog([ShopSetting::class]),
            $eventDispatcher,
        );
    }

    #[Test]
    public function it_dispatches_the_value_read(): void
    {
        $events = [];
        $eventDispatcher = new EventDispatcher();
        $eventDispatcher->addListener(WebsiteSettingReadEvent::class, static function (WebsiteSettingReadEvent $event) use (&$events): void {
            $events[] = $event;
        });

        self::assertSame(42, self::reader($eventDispatcher, ['max_items' => '42'])->get('max_items', new IntValue()));

        self::assertCount(1, $events);
        self::assertSame(42, $events[0]->value);
        self::assertSame('max_items', $events[0]->context->name);
        self::assertSame(ShopSetting::MaxItems, $events[0]->context->setting);
    }

    #[Test]
    public function it_dispatches_a_setting_that_does_not_exist(): void
    {
        $events = [];
        $eventDispatcher = new EventDispatcher();
        $eventDispatcher->addListener(WebsiteSettingReadEvent::class, static function (WebsiteSettingReadEvent $event) use (&$events): void {
            $events[] = $event;
        });

        self::assertNull(self::reader($eventDispatcher, [])->getString('unknown'));

        self::assertCount(1, $events);
        self::assertNull($events[0]->value);
        self::assertNull($events[0]->context->setting);
    }

    #[Test]
    public function it_dispatches_nothing_without_listeners(): void
    {
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->method('hasListeners')->willReturn(false);
        $eventDispatcher->expects($this->never())->method('dispatch');

        self::assertTrue(self::reader($eventDispatcher, ['flag' => true])->getBool('flag'));
    }
}
