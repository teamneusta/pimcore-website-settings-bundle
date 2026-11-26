<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\StringList;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IntListTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new IntList())->type());
    }

    #[Test]
    public function convert_casts_the_numeric_parts(): void
    {
        self::assertSame([1, 2, 3], (new IntList())->convert('1, 2 ,3'));
    }

    #[Test]
    public function convert_drops_non_numeric_parts(): void
    {
        self::assertSame([1, 3], (new IntList())->convert('1, foo,, 3'));
    }

    #[Test]
    public function convert_uses_the_given_separator(): void
    {
        self::assertSame([1, 2], (new IntList(';'))->convert('1;2'));
    }

    #[Test]
    public function validate_accepts_integers_and_empty_parts(): void
    {
        self::assertNull((new IntList())->validate('1, -2,, 3 '));
    }

    #[Test]
    public function validate_names_the_first_invalid_part(): void
    {
        self::assertSame(
            'Expected a list of integers separated by ",", but "1.5" is not an integer.',
            (new IntList())->validate('1, 1.5, foo'),
        );
    }

    #[Test]
    public function validate_rejects_an_integer_beyond_the_range(): void
    {
        self::assertSame(
            'Expected a list of integers separated by ",", but "99999999999999999999" is not an integer.',
            (new IntList())->validate('1, 99999999999999999999'),
        );
    }

    #[Test]
    public function it_rejects_an_empty_separator(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new IntList('');
    }

    #[Test]
    public function accepts_only_int_lists_with_the_same_separator(): void
    {
        self::assertTrue((new IntList())->accepts(new IntList()));
        self::assertFalse((new IntList())->accepts(new IntList(';')));
        self::assertFalse((new IntList())->accepts(new StringList()));
    }
}
