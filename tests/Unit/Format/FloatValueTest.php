<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\FloatValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\StringList;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class FloatValueTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new FloatValue())->type());
    }

    #[Test]
    #[TestWith(['19.5', 19.5])]
    #[TestWith(['42', 42.0])]
    #[TestWith(['1e3', 1000.0])]
    public function convert_casts_a_numeric_text(string $value, float $expected): void
    {
        self::assertSame($expected, (new FloatValue())->convert($value));
    }

    #[Test]
    #[TestWith(['nope'])]
    #[TestWith(['19,5'])]
    public function convert_throws_for_a_non_numeric_text(string $value): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage('Expected a numeric value.');

        (new FloatValue())->convert($value);
    }

    #[Test]
    public function validate_accepts_a_number(): void
    {
        self::assertNull((new FloatValue())->validate(' 19.5 '));
    }

    #[Test]
    public function validate_rejects_a_decimal_comma(): void
    {
        self::assertSame('Expected a number.', (new FloatValue())->validate('19,5'));
    }

    #[Test]
    public function accepts_itself_and_int(): void
    {
        self::assertTrue((new FloatValue())->accepts(new FloatValue()));
        self::assertTrue((new FloatValue())->accepts(new IntValue()));
        self::assertFalse((new FloatValue())->accepts(new StringList()));
    }
}
