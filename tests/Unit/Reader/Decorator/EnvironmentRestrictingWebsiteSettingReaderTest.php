<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\EnvironmentRestrictingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryWebsiteConfig;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class EnvironmentRestrictingWebsiteSettingReaderTest extends TestCase
{
    /**
     * @param array<string, mixed> $values
     */
    private static function reader(string $environment, array $values, ?LoggerInterface $logger = null): EnvironmentRestrictingWebsiteSettingReader
    {
        return new EnvironmentRestrictingWebsiteSettingReader(
            new PimcoreWebsiteSettingReader(new InMemoryWebsiteConfig($values)),
            new SettingCatalog([ShopSetting::class]),
            $environment,
            $logger,
        );
    }

    #[Test]
    public function it_ignores_a_setting_outside_of_its_environments(): void
    {
        self::assertNull(self::reader('dev', ['maintenance_mode' => true])->getBool(ShopSetting::MaintenanceMode));
    }

    #[Test]
    public function it_ignores_a_setting_read_by_name(): void
    {
        self::assertNull(self::reader('dev', ['maintenance_mode' => true])->getBool('maintenance_mode'));
    }

    #[Test]
    public function it_returns_a_setting_in_its_environments(): void
    {
        self::assertTrue(self::reader('prod', ['maintenance_mode' => true])->getBool(ShopSetting::MaintenanceMode));
    }

    #[Test]
    public function it_returns_a_setting_without_environments_everywhere(): void
    {
        self::assertSame('Foo Shop', self::reader('dev', ['shop_name' => 'Foo Shop'])->getString(ShopSetting::ShopName));
    }

    #[Test]
    public function it_returns_a_setting_without_description_everywhere(): void
    {
        self::assertTrue(self::reader('dev', ['unknown' => true])->getBool('unknown'));
    }

    #[Test]
    public function it_logs_an_ignored_setting_once(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning')->with(
            self::stringContains('is configured, but ignored'),
            ['name' => 'maintenance_mode', 'allowed' => 'prod', 'environment' => 'dev'],
        );

        $reader = self::reader('dev', ['maintenance_mode' => true], $logger);
        $reader->getBool(ShopSetting::MaintenanceMode);
        $reader->getBool(ShopSetting::MaintenanceMode);
    }

    #[Test]
    public function it_does_not_log_a_value_without_effect(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('warning');

        self::assertNull(self::reader('dev', ['maintenance_mode' => false], $logger)->getBool(ShopSetting::MaintenanceMode));
    }
}
