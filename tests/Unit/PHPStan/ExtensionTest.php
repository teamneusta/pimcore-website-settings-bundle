<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\DescribedSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ForbiddenPimcoreApiRule;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ReadWebsiteSettingRule;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\Test;

final class ExtensionTest extends PHPStanTestCase
{
    #[Test]
    public function it_registers_the_rules_as_configured(): void
    {
        $container = self::getContainer();

        self::assertCount(1, RegisteredRules::of($container, ReadWebsiteSettingRule::class));
        self::assertCount(1, RegisteredRules::of($container, ForbiddenPimcoreApiRule::class));
        self::assertSame(ShopSetting::MaxItems, $container->getByType(DescribedSettings::class)->find('max_items'));
    }

    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../Fixtures/PHPStan/extension-configured.neon'];
    }
}
