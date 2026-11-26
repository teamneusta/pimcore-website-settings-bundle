<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DocumentOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

final class ObjectOfTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_object(): void
    {
        self::assertSame(Type::Object, (new ObjectOf(DataObject\Folder::class))->type());
    }

    #[Test]
    public function convert_returns_an_instance_of_the_class(): void
    {
        $folder = self::createStub(DataObject\Folder::class);

        self::assertSame($folder, (new ObjectOf(DataObject\Folder::class))->convert($folder));
    }

    #[Test]
    public function convert_throws_for_another_class(): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage(\sprintf('Expected an instance of "%s", but got', DataObject\Folder::class));

        (new ObjectOf(DataObject\Folder::class))->convert(self::createStub(DataObject\Concrete::class));
    }

    #[Test]
    public function validate_checks_the_class(): void
    {
        $format = new ObjectOf(DataObject\Folder::class);

        self::assertNull($format->validate(self::createStub(DataObject\Folder::class)));
        self::assertStringStartsWith('Expected an instance of', (string) $format->validate(self::createStub(DataObject\Concrete::class)));
    }

    #[Test]
    public function accepts_the_class_and_its_subclasses(): void
    {
        self::assertTrue((new ObjectOf(DataObject::class))->accepts(new ObjectOf(DataObject\Folder::class)));
        self::assertTrue((new ObjectOf(DataObject\Folder::class))->accepts(new ObjectOf(DataObject\Folder::class)));
        self::assertFalse((new ObjectOf(DataObject\Folder::class))->accepts(new ObjectOf(DataObject::class)));
        self::assertFalse((new ObjectOf(DataObject::class))->accepts(new DocumentOf(Document::class)));
    }
}
