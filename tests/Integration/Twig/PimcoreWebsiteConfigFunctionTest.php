<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Twig;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;
use Twig\Environment;
use Twig\Error\SyntaxError;

final class PimcoreWebsiteConfigFunctionTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    // Twig reuses a compiled template of the same source and extensions, so each test renders its own
    private const string TEMPLATE = "{{ pimcore_website_config('unknown', 'fallback') }}{# %s #}";

    #[Test]
    public function it_allows_pimcores_function_by_default(): void
    {
        self::bootKernel();

        self::assertSame('fallback', self::render(\sprintf(self::TEMPLATE, __FUNCTION__)));
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['pimcore_website_config' => 'deprecate'])]
    public function it_deprecates_pimcores_function(): void
    {
        self::bootKernel();
        // the deprecation is triggered when the template is compiled
        self::twig()->setCache(false);

        // caught here, since the kernel of Symfony 6.4 registers an error handler that hides it from PHPUnit
        $deprecations = [];
        set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $output = self::render(\sprintf(self::TEMPLATE, __FUNCTION__));
        } finally {
            restore_error_handler();
        }

        // dependencies may trigger their own when the extensions are initialized
        $deprecations = array_values(array_filter($deprecations, static fn (string $message): bool => str_contains($message, 'pimcore_website_config')));

        self::assertSame('fallback', $output);
        self::assertCount(1, $deprecations);
        self::assertMatchesRegularExpression('/^Since teamneusta\/pimcore-website-settings-bundle 0\.1: Twig Function "pimcore_website_config" is deprecated; use "website_settings" instead in .+ at line 1\.$/', $deprecations[0]);
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['pimcore_website_config' => 'remove'])]
    public function it_removes_pimcores_function(): void
    {
        self::bootKernel();

        $this->expectException(SyntaxError::class);
        $this->expectExceptionMessageMatches('/^The function "pimcore_website_config" is removed, use "website_settings" instead in .+ at line 1\.$/');

        self::render(\sprintf(self::TEMPLATE, __FUNCTION__));
    }

    private static function render(string $template): string
    {
        return self::twig()->createTemplate($template)->render();
    }

    private static function twig(): Environment
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig;
    }
}
