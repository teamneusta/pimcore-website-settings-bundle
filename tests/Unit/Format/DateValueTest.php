<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DateValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\StringList;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DateValueTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new DateValue())->type());
    }

    #[Test]
    public function convert_parses_the_date_at_midnight(): void
    {
        self::assertSame('2026-11-26 00:00:00', (new DateValue('d.m.Y'))->convert('26.11.2026')->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function convert_defaults_to_iso_dates(): void
    {
        self::assertSame('2026-11-26', (new DateValue())->convert('2026-11-26')->format('Y-m-d'));
    }

    #[Test]
    public function convert_lets_an_overflowing_date_roll_over(): void
    {
        self::assertSame('2026-03-03', (new DateValue('d.m.Y'))->convert('31.02.2026')->format('Y-m-d'));
    }

    #[Test]
    public function convert_throws_for_another_format(): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage('Expected a date in the format "d.m.Y".');

        (new DateValue('d.m.Y'))->convert('2026-11-26');
    }

    #[Test]
    public function validate_accepts_a_date_in_the_format(): void
    {
        self::assertNull((new DateValue('d.m.Y'))->validate('26.11.2026'));
    }

    #[Test]
    public function validate_rejects_an_overflowing_date(): void
    {
        self::assertSame('Expected a date in the format "d.m.Y".', (new DateValue('d.m.Y'))->validate('31.02.2026'));
    }

    #[Test]
    public function accepts_only_the_same_format(): void
    {
        self::assertTrue((new DateValue('d.m.Y'))->accepts(new DateValue('d.m.Y')));
        self::assertFalse((new DateValue('d.m.Y'))->accepts(new DateValue()));
        self::assertFalse((new DateValue())->accepts(new StringList()));
    }
}
