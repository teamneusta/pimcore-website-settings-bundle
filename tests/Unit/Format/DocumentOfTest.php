<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DocumentOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\Document;

final class DocumentOfTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_document(): void
    {
        self::assertSame(Type::Document, (new DocumentOf(Document\Page::class))->type());
    }

    #[Test]
    public function convert_returns_an_instance_of_the_class(): void
    {
        $page = self::createStub(Document\Page::class);

        self::assertSame($page, (new DocumentOf(Document\Page::class))->convert($page));
    }

    #[Test]
    public function convert_throws_for_another_class(): void
    {
        $this->expectException(InvalidValue::class);

        (new DocumentOf(Document\Page::class))->convert(self::createStub(Document\Link::class));
    }

    #[Test]
    public function accepts_the_class_and_its_subclasses(): void
    {
        self::assertTrue((new DocumentOf(Document::class))->accepts(new DocumentOf(Document\Page::class)));
        self::assertFalse((new DocumentOf(Document\Page::class))->accepts(new DocumentOf(Document::class)));
    }
}
