<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\EmailValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\UrlValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EmailValueTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new EmailValue())->type());
    }

    #[Test]
    public function convert_trims_any_text(): void
    {
        self::assertSame('shop@example.com', (new EmailValue())->convert(' shop@example.com '));
    }

    #[Test]
    public function validate_checks_the_address(): void
    {
        self::assertNull((new EmailValue())->validate('shop@example.com'));
        self::assertSame('Expected an email address.', (new EmailValue())->validate('shop@'));
    }

    #[Test]
    public function accepts_only_itself(): void
    {
        self::assertTrue((new EmailValue())->accepts(new EmailValue()));
        self::assertFalse((new EmailValue())->accepts(new UrlValue()));
    }
}
