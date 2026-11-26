<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Documentation;

use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\FormatLabel;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DateValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\CustomFormat;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\Folder;

final class FormatLabelTest extends TestCase
{
    #[Test]
    public function it_is_empty_without_format(): void
    {
        self::assertSame('', FormatLabel::of(null));
    }

    #[Test]
    public function it_names_the_format_and_its_arguments(): void
    {
        self::assertSame('IntValue', FormatLabel::of(new IntValue()));
        self::assertSame('IntList(";")', FormatLabel::of(new IntList(';')));
        self::assertSame('DateValue("d.m.Y")', FormatLabel::of(new DateValue('d.m.Y')));
        self::assertSame('ObjectOf(Folder)', FormatLabel::of(new ObjectOf(Folder::class)));
    }

    #[Test]
    public function it_skips_arguments_that_are_not_scalar(): void
    {
        self::assertSame('CustomFormat(Folder, "/^\d+$/", 3, true)', FormatLabel::of(new CustomFormat()));
    }
}
