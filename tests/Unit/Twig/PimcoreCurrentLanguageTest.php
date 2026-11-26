<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Twig;

use Neusta\Pimcore\WebsiteSettingsBundle\Twig\PimcoreCurrentLanguage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Localization\LocaleServiceInterface;

final class PimcoreCurrentLanguageTest extends TestCase
{
    #[Test]
    public function it_is_the_locale_of_pimcore(): void
    {
        $localeService = self::createStub(LocaleServiceInterface::class);
        $localeService->method('getLocale')->willReturn('de_CH');

        self::assertSame('de_CH', (new PimcoreCurrentLanguage($localeService))->language());
    }
}
