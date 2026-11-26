<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\StringList;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StringListTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new StringList())->type());
    }

    #[Test]
    public function convert_splits_trims_and_drops_empty_parts(): void
    {
        self::assertSame(['foo', 'bar', 'baz'], (new StringList())->convert(' foo, bar,,baz , '));
    }

    #[Test]
    public function convert_uses_the_given_separator(): void
    {
        self::assertSame(['foo, bar', 'baz'], (new StringList(';'))->convert('foo, bar; baz'));
    }

    #[Test]
    public function validate_accepts_any_text(): void
    {
        self::assertNull((new StringList())->validate('foo, bar'));
    }

    #[Test]
    public function it_rejects_an_empty_separator(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StringList('');
    }

    #[Test]
    public function accepts_string_and_int_lists_with_the_same_separator(): void
    {
        self::assertTrue((new StringList())->accepts(new StringList()));
        self::assertTrue((new StringList())->accepts(new IntList()));
        self::assertTrue((new StringList(';'))->accepts(new IntList(';')));
        self::assertFalse((new StringList())->accepts(new StringList(';')));
        self::assertFalse((new StringList())->accepts(new IntList(';')));
        self::assertFalse((new StringList())->accepts(new IntValue()));
    }
}
