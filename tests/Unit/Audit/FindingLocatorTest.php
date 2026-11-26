<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\Finding;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\FindingLocator;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FindingLocatorTest extends TestCase
{
    /**
     * @param list<string> $enums
     *
     * @return array{path: string, line: int}
     */
    private static function locate(string $setting, array $enums = [ShopSetting::class], ?string $projectDir = null, ?string $basePath = null): array
    {
        $root = \dirname(__DIR__, 3);

        return (new FindingLocator(new SettingCatalog($enums), $projectDir ?? $root))
            ->locate(Finding::warning($setting, 'Something.'), $basePath ?? $root);
    }

    private static function lineOf(string $case): int
    {
        $lines = file(\dirname(__DIR__, 2) . '/Fixtures/Catalog/ShopSetting.php') ?: [];

        foreach ($lines as $number => $content) {
            if (str_contains($content, 'case ' . $case . ' ')) {
                return $number + 1;
            }
        }

        self::fail('Case not found.');
    }

    #[Test]
    public function it_locates_the_case_of_a_described_setting(): void
    {
        self::assertSame(['path' => 'tests/Fixtures/Catalog/ShopSetting.php', 'line' => self::lineOf('MaxItems')], self::locate('max_items'));
    }

    #[Test]
    public function it_locates_a_setting_without_description_in_the_first_enum(): void
    {
        self::assertSame(['path' => 'tests/Fixtures/Catalog/ShopSetting.php', 'line' => 1], self::locate('unknown'));
    }

    #[Test]
    public function it_keeps_the_path_of_a_file_outside_of_the_base_path(): void
    {
        self::assertStringStartsWith('/', self::locate('max_items', basePath: '/elsewhere')['path']);
    }

    #[Test]
    public function it_makes_the_path_relative_to_the_base_path(): void
    {
        $root = \dirname(__DIR__, 3);

        self::assertSame('Catalog/ShopSetting.php', self::locate('max_items', basePath: $root . '/tests/Fixtures')['path']);
        self::assertSame(basename($root) . '/tests/Fixtures/Catalog/ShopSetting.php', self::locate('max_items', basePath: \dirname($root))['path']);
    }

    #[Test]
    public function it_falls_back_to_the_composer_json_of_the_project_without_enums(): void
    {
        $root = \dirname(__DIR__, 3);

        self::assertSame(['path' => 'composer.json', 'line' => 1], self::locate('unknown', []));
        self::assertSame(['path' => 'tests/app/composer.json', 'line' => 1], self::locate('unknown', [], $root . '/tests/app'));
    }

    #[Test]
    public function the_default_base_path_is_the_root_of_the_git_repository(): void
    {
        $root = \dirname(__DIR__, 3);

        self::assertSame($root, (new FindingLocator(new SettingCatalog([]), $root . '/tests/app'))->defaultBasePath());
        self::assertSame('/', (new FindingLocator(new SettingCatalog([]), '/'))->defaultBasePath());
    }
}
