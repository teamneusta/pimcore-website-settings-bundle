<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\EmailValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\UrlValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class UrlValueTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new UrlValue())->type());
    }

    #[Test]
    public function convert_trims_any_text(): void
    {
        self::assertSame('https://example.com/terms', (new UrlValue())->convert(' https://example.com/terms '));
        self::assertSame('/terms', (new UrlValue())->convert('/terms'));
    }

    #[Test]
    #[TestWith(['https://example.com/terms'])]
    #[TestWith(['HTTP://example.com'])]
    public function validate_accepts_a_url_with_the_scheme(string $value): void
    {
        self::assertNull((new UrlValue())->validate($value));
    }

    #[Test]
    #[TestWith(['/terms'])]
    #[TestWith(['example.com'])]
    #[TestWith(['ftp://example.com'])]
    public function validate_rejects_anything_else(string $value): void
    {
        self::assertSame('Expected a URL starting with "http://", "https://".', (new UrlValue())->validate($value));
    }

    #[Test]
    public function validate_uses_the_given_schemes(): void
    {
        self::assertNull((new UrlValue(['ftp']))->validate('ftp://example.com'));
    }

    #[Test]
    public function accepts_only_itself(): void
    {
        self::assertTrue((new UrlValue())->accepts(new UrlValue()));
        self::assertFalse((new UrlValue())->accepts(new EmailValue()));
    }
}
