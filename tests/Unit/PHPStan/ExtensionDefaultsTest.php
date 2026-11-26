<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\DescribedSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ForbiddenPimcoreApiRule;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ReadWebsiteSettingRule;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\Test;

final class ExtensionDefaultsTest extends PHPStanTestCase
{
    #[Test]
    public function it_checks_the_reads_but_allows_pimcores_api_by_default(): void
    {
        $container = self::getContainer();

        self::assertCount(1, RegisteredRules::of($container, ReadWebsiteSettingRule::class));
        self::assertCount(0, RegisteredRules::of($container, ForbiddenPimcoreApiRule::class));
        self::assertNull($container->getByType(DescribedSettings::class)->find('max_items'));
    }

    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon'];
    }
}
