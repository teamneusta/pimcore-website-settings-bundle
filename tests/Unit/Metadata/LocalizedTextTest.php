<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Metadata;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\LocalizedText;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class LocalizedTextTest extends TestCase
{
    #[Test]
    #[TestWith(['de', 'Deutsch'])]
    #[TestWith(['de_CH', 'Schweizerdeutsch'])]
    #[TestWith(['de-CH', 'Schweizerdeutsch'])]
    #[TestWith(['de_AT', 'Deutsch'])]
    #[TestWith(['fr', 'English'])]
    public function it_falls_back_from_the_locale_to_its_language_then_to_the_first_text(string $locale, string $expected): void
    {
        $text = new LocalizedText(en: 'English', de: 'Deutsch', de_CH: 'Schweizerdeutsch');

        self::assertSame($expected, $text->trans(self::translator('en'), $locale));
    }

    #[Test]
    public function it_covers_a_locale_with_a_text_for_it_or_its_language(): void
    {
        $text = new LocalizedText(en: 'English', de_CH: 'Schweizerdeutsch');

        self::assertTrue($text->covers('en'));
        self::assertTrue($text->covers('en_GB'));
        self::assertTrue($text->covers('de-CH'));
        self::assertFalse($text->covers('de'));
        self::assertFalse($text->covers('fr'));
    }

    #[Test]
    public function it_uses_the_locale_of_the_translator_by_default(): void
    {
        self::assertSame('Deutsch', (new LocalizedText(en: 'English', de: 'Deutsch'))->trans(self::translator('de')));
    }

    #[Test]
    public function it_requires_a_text(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A localized text needs at least one text.');

        new LocalizedText();
    }

    #[Test]
    public function it_rejects_positional_arguments(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Pass the texts as named arguments');

        new LocalizedText('English');
    }

    private static function translator(string $locale): TranslatorInterface
    {
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('getLocale')->willReturn($locale);

        return $translator;
    }
}
