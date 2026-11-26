<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\EnumValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\StringList;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\ListLayout;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Priority;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EnumValueTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_text(): void
    {
        self::assertSame(Type::Text, (new EnumValue(ListLayout::class))->type());
    }

    #[Test]
    public function convert_returns_the_case_of_the_value(): void
    {
        self::assertSame(ListLayout::Grid, (new EnumValue(ListLayout::class))->convert(' grid '));
        self::assertSame(Priority::High, (new EnumValue(Priority::class))->convert('2'));
    }

    #[Test]
    public function convert_throws_for_an_unknown_value(): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage('Expected one of "grid", "list".');

        (new EnumValue(ListLayout::class))->convert('Grid');
    }

    #[Test]
    public function validate_checks_the_value(): void
    {
        self::assertNull((new EnumValue(ListLayout::class))->validate('list'));
        self::assertNull((new EnumValue(Priority::class))->validate('1'));
        self::assertSame('Expected one of "1", "2".', (new EnumValue(Priority::class))->validate('1.0'));
        self::assertSame('Expected one of "1", "2".', (new EnumValue(Priority::class))->validate('3'));
    }

    #[Test]
    public function accepts_only_the_same_enum(): void
    {
        self::assertTrue((new EnumValue(ListLayout::class))->accepts(new EnumValue(ListLayout::class)));
        self::assertFalse((new EnumValue(ListLayout::class))->accepts(new EnumValue(Priority::class)));
        self::assertFalse((new EnumValue(ListLayout::class))->accepts(new StringList()));
    }
}
