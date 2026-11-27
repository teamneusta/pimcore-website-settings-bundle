<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\Folder;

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
    public function it_names_the_parameter_with_the_class_of_an_element(): void
    {
        $attribute = new ReadsWebsiteSetting(Type::Document, classParameter: 'type');

        self::assertSame('type', $attribute->classParameter);
        self::assertNull((new ReadsWebsiteSetting(Type::Document))->classParameter);
    }

    #[Test]
    public function it_rejects_a_class_parameter_for_a_type_that_is_no_element(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('Only an asset, document or object is read with a class, not the type "text".'));

        new ReadsWebsiteSetting(Type::Text, classParameter: 'class');
    }

    #[Test]
    public function it_rejects_a_class_parameter_with_a_format(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('The format gives the class already, the method needs no class parameter.'));

        new ReadsWebsiteSetting(format: new ObjectOf(Folder::class), classParameter: 'class');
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
