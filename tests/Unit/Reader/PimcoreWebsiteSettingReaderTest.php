<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\TypeMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\StringList;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryWebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\IntBackedSettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\StringBackedSettingName;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\Document;

/**
 * Covers the cached path only (no $siteId); the direct path needs a database.
 *
 * @see \Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Reader\PimcoreWebsiteSettingReaderTest
 */
final class PimcoreWebsiteSettingReaderTest extends TestCase
{
    /**
     * @param array<string, mixed> $values
     */
    private static function subject(array $values): PimcoreWebsiteSettingReader
    {
        return new PimcoreWebsiteSettingReader(new InMemoryWebsiteConfig($values));
    }

    #[Test]
    public function getBool_returns_the_cached_value(): void
    {
        self::assertTrue(self::subject(['flag' => true])->getBool('flag'));
    }

    #[Test]
    public function getBool_returns_null_if_not_found(): void
    {
        self::assertNull(self::subject([])->getBool('flag'));
    }

    #[Test]
    public function getBool_throws_if_the_setting_is_not_of_type_bool(): void
    {
        $this->expectException(TypeMismatch::class);
        $this->expectExceptionMessage('Expected the type of the website setting with the name "flag" to be "bool" but got "text".');

        self::subject(['flag' => 'not a bool'])->getBool('flag');
    }

    #[Test]
    public function getString_returns_the_cached_value(): void
    {
        self::assertSame('Foo Shop', self::subject(['shop_name' => 'Foo Shop'])->getString('shop_name'));
    }

    #[Test]
    public function getString_keeps_an_empty_text(): void
    {
        self::assertSame('', self::subject(['shop_name' => ''])->getString('shop_name'));
    }

    #[Test]
    public function getString_falls_back_to_the_cached_value_of_the_fallback_language(): void
    {
        $reader = self::subject(['shop_name@en' => 'Foo Shop', 'shop_name@de' => 'Foo Laden']);

        self::assertSame('Foo Shop', $reader->getString('shop_name', 'fr', fallbackLanguage: 'en'));
        self::assertSame('Foo Laden', $reader->getString('shop_name', 'de', fallbackLanguage: 'en'));
    }

    #[Test]
    public function getString_throws_if_the_setting_is_not_of_type_text(): void
    {
        $this->expectException(TypeMismatch::class);
        $this->expectExceptionMessage('Expected the type of the website setting with the name "shop_name" to be "text" but got "bool".');

        self::subject(['shop_name' => true])->getString('shop_name');
    }

    #[Test]
    public function getAsset_returns_the_cached_element(): void
    {
        $asset = self::createStub(Asset::class);

        self::assertSame($asset, self::subject(['logo' => $asset])->getAsset('logo'));
    }

    #[Test]
    public function getAsset_throws_if_the_setting_is_not_of_type_asset(): void
    {
        $this->expectException(TypeMismatch::class);
        $this->expectExceptionMessage('Expected the type of the website setting with the name "logo" to be "asset" but got "text".');

        self::subject(['logo' => 'not an asset'])->getAsset('logo');
    }

    #[Test]
    public function getDocument_returns_the_cached_element(): void
    {
        $document = self::createStub(Document::class);

        self::assertSame($document, self::subject(['imprint' => $document])->getDocument('imprint'));
    }

    #[Test]
    public function getObject_returns_a_concrete_data_object(): void
    {
        $object = self::createStub(Concrete::class);

        self::assertSame($object, self::subject(['address' => $object])->getObject('address'));
    }

    #[Test]
    public function getObject_throws_if_the_setting_is_not_of_type_object(): void
    {
        $this->expectException(TypeMismatch::class);
        $this->expectExceptionMessage('Expected the type of the website setting with the name "address" to be "object" but got "asset".');

        self::subject(['address' => self::createStub(Asset::class)])->getObject('address');
    }

    #[Test]
    public function getters_forward_the_language(): void
    {
        $subject = self::subject(['shop_name' => 'Foo Shop', 'shop_name@de' => 'Foo Laden']);

        self::assertSame('Foo Laden', $subject->getString('shop_name', 'de'));
    }

    #[Test]
    public function get_converts_the_value_with_the_format(): void
    {
        $subject = self::subject(['max_items' => '42', 'ids' => '1, 2,3']);

        self::assertSame(42, $subject->get('max_items', new IntValue()));
        self::assertSame([1, 2, 3], $subject->get('ids', new IntList()));
    }

    #[Test]
    public function get_returns_null_if_not_found(): void
    {
        self::assertNull(self::subject([])->get('max_items', new IntValue()));
    }

    #[Test]
    public function get_returns_null_for_an_empty_text(): void
    {
        // Pimcore's cached website config stores an unset text as ""
        $subject = self::subject(['max_items' => '', 'ids' => '']);

        self::assertNull($subject->get('max_items', new IntValue()));
        self::assertNull($subject->get('ids', new StringList()));
    }

    #[Test]
    public function get_throws_if_the_setting_is_not_of_the_formats_type(): void
    {
        $this->expectException(TypeMismatch::class);
        $this->expectExceptionMessage('Expected the type of the website setting with the name "max_items" to be "text" but got "bool".');

        self::subject(['max_items' => true])->get('max_items', new IntValue());
    }

    #[Test]
    public function get_throws_with_the_setting_name_if_the_value_cannot_be_converted(): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage('Invalid value of the website setting with the name "max_items": Expected a numeric value.');

        self::subject(['max_items' => 'not a number'])->get('max_items', new IntValue());
    }

    #[Test]
    public function get_throws_if_the_element_is_not_of_the_formats_class(): void
    {
        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage(\sprintf('Expected an instance of "%s"', DataObject\Folder::class));

        self::subject(['folder' => self::createStub(Concrete::class)])->get('folder', new ObjectOf(DataObject\Folder::class));
    }

    #[Test]
    public function name_accepts_a_backed_enum_case_resolved_via_its_value(): void
    {
        self::assertSame('Foo Shop', self::subject(['shop_name' => 'Foo Shop'])->getString(StringBackedSettingName::ShopName));
    }

    #[Test]
    public function name_rejects_an_int_backed_enum_case(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(\sprintf('Website setting names must be strings, but "%s" is backed by int.', IntBackedSettingName::class));

        self::subject([])->get(IntBackedSettingName::ShopName, new IntValue());
    }
}
