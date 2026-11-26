<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\AssetOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\Asset;

final class AssetOfTest extends TestCase
{
    #[Test]
    public function it_is_stored_as_asset(): void
    {
        self::assertSame(Type::Asset, (new AssetOf(Asset\Image::class))->type());
    }

    #[Test]
    public function convert_returns_an_instance_of_the_class(): void
    {
        $image = self::createStub(Asset\Image::class);

        self::assertSame($image, (new AssetOf(Asset\Image::class))->convert($image));
    }

    #[Test]
    public function convert_throws_for_another_class(): void
    {
        $this->expectException(InvalidValue::class);

        (new AssetOf(Asset\Image::class))->convert(self::createStub(Asset\Document::class));
    }

    #[Test]
    public function accepts_the_class_and_its_subclasses(): void
    {
        self::assertTrue((new AssetOf(Asset::class))->accepts(new AssetOf(Asset\Image::class)));
        self::assertFalse((new AssetOf(Asset\Image::class))->accepts(new AssetOf(Asset::class)));
    }
}
