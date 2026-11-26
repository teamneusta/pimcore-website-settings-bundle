<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\DescribedSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ReadWebsiteSettingRule;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\Test;

final class ExtensionTest extends PHPStanTestCase
{
    #[Test]
    public function it_registers_the_rule_with_the_configured_enums(): void
    {
        $container = self::getContainer();

        $rules = array_filter($container->getServicesByTag('phpstan.rules.rule'), static fn (mixed $rule): bool => $rule instanceof ReadWebsiteSettingRule);

        self::assertCount(1, $rules);
        self::assertSame(ShopSetting::MaxItems, $container->getByType(DescribedSettings::class)->find('max_items'));
    }

    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../Fixtures/PHPStan/extension-with-enums.neon'];
    }
}
