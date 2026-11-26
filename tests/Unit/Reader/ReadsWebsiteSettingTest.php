<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReadsWebsiteSettingTest extends TestCase
{
    #[Test]
    public function it_reads_a_type(): void
    {
        $attribute = new ReadsWebsiteSetting(Type::Bool);

        self::assertSame(Type::Bool, $attribute->type);
        self::assertNull($attribute->format);
    }

    #[Test]
    public function it_takes_the_type_from_the_format(): void
    {
        $format = new IntValue();
        $attribute = new ReadsWebsiteSetting(format: $format);

        self::assertSame(Type::Text, $attribute->type);
        self::assertSame($format, $attribute->format);
    }

    #[Test]
    public function it_needs_a_type_or_a_format(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('Give the type or the format the method reads.'));

        new ReadsWebsiteSetting();
    }

    #[Test]
    public function it_rejects_a_type_the_format_does_not_read(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('The format reads the type "text", not "bool".'));

        new ReadsWebsiteSetting(Type::Bool, new IntValue());
    }
}
