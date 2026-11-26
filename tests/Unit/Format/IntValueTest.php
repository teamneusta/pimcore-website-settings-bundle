<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\FloatValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class IntValueTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new IntValue())->type());
    }

    #[Test]
    #[TestWith(['42', 42])]
    #[TestWith([' -7 ', -7])]
    #[TestWith(['42.7', 42])]
    public function convert_casts_a_numeric_text(string $value, int $expected): void
    {
        self::assertSame($expected, (new IntValue())->convert($value));
    }

    #[Test]
    public function convert_throws_for_a_non_numeric_text(): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage('Expected a numeric value.');

        (new IntValue())->convert('not a number');
    }

    #[Test]
    #[TestWith(['42'])]
    #[TestWith([' -7 '])]
    #[TestWith(['007'])]
    #[TestWith(['-0'])]
    #[TestWith(['9223372036854775807'])]
    #[TestWith(['-9223372036854775808'])]
    public function validate_accepts_an_integer(string $value): void
    {
        self::assertNull((new IntValue())->validate($value));
    }

    #[Test]
    #[TestWith(['42.7'])]
    #[TestWith(['1e3'])]
    #[TestWith(['9223372036854775808'])]
    #[TestWith(['-9223372036854775809'])]
    #[TestWith(['not a number'])]
    public function validate_rejects_anything_else(string $value): void
    {
        self::assertSame('Expected an integer.', (new IntValue())->validate($value));
    }

    #[Test]
    public function accepts_only_itself(): void
    {
        self::assertTrue((new IntValue())->accepts(new IntValue()));
        self::assertFalse((new IntValue())->accepts(new FloatValue()));
    }
}
