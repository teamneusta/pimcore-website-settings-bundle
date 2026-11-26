<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryWebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\RecordingDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

final class AbstractWebsiteSettingReaderDecoratorTest extends TestCase
{
    /**
     * @param array<string, mixed> $values
     */
    private static function decorator(array $values): RecordingDecorator
    {
        return new RecordingDecorator(
            new PimcoreWebsiteSettingReader(new InMemoryWebsiteConfig($values)),
            new SettingCatalog([ShopSetting::class]),
        );
    }

    #[Test]
    public function it_hands_every_getter_through(): void
    {
        $asset = self::createStub(Asset::class);
        $document = self::createStub(Document::class);
        $object = self::createStub(DataObject::class);
        $decorator = self::decorator([
            'flag' => true,
            'text' => 'foo',
            'number' => '42',
            'asset' => $asset,
            'document' => $document,
            'object' => $object,
        ]);

        self::assertTrue($decorator->getBool('flag'));
        self::assertSame('foo', $decorator->getString('text'));
        self::assertSame(42, $decorator->get('number', new IntValue()));
        self::assertSame($asset, $decorator->getAsset('asset'));
        self::assertSame($document, $decorator->getDocument('document'));
        self::assertSame($object, $decorator->getObject('object'));

        self::assertSame(
            ['getBool', 'getString', 'get', 'getAsset', 'getDocument', 'getObject'],
            array_map(static fn (ReadContext $context): string => $context->getter, $decorator->before),
        );
        self::assertSame(
            [Type::Bool, Type::Text, Type::Text, Type::Asset, Type::Document, Type::Object],
            array_map(static fn (ReadContext $context): Type => $context->type, $decorator->before),
        );
    }

    #[Test]
    public function it_describes_the_call(): void
    {
        $decorator = self::decorator(['max_items@de' => '42']);
        $format = new IntValue();

        $decorator->get(ShopSetting::MaxItems, $format, 'de');

        self::assertEquals(
            new ReadContext('max_items', 'get', Type::Text, $format, ShopSetting::MaxItems, 'de'),
            $decorator->before[0],
        );
    }

    #[Test]
    public function it_looks_up_the_description_of_a_name(): void
    {
        $decorator = self::decorator([]);

        $decorator->getString('shop_name');
        $decorator->getString('unknown');

        self::assertSame(ShopSetting::ShopName, $decorator->before[0]->setting);
        self::assertNull($decorator->before[1]->setting);
        self::assertNull($decorator->before[1]->metadata());
    }

    #[Test]
    public function it_returns_the_value_of_after_read(): void
    {
        $decorator = self::decorator(['text' => 'foo']);
        $decorator->replaceWithNull = true;

        self::assertNull($decorator->getString('text'));
        self::assertSame(['foo'], $decorator->after);
    }
}
