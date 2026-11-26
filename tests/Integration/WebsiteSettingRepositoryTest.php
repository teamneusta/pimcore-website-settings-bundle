<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration;

use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DocumentOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\StringBackedSettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingWriteRepository;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;
use Pimcore\Model\WebsiteSetting as PimcoreWebsiteSetting;
use Pimcore\Test\KernelTestCase;

final class WebsiteSettingRepositoryTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    private WebsiteSettingReader $reader;
    private WebsiteSettingWriteRepository $writer;

    #[\Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $reader = self::getContainer()->get('test.website_setting_reader');
        $writer = self::getContainer()->get('test.website_setting_write_repository');
        self::assertInstanceOf(WebsiteSettingReader::class, $reader);
        self::assertInstanceOf(WebsiteSettingWriteRepository::class, $writer);

        $this->reader = $reader;
        $this->writer = $writer;
    }

    /**
     * Regression test: saving a site-specific setting must not overwrite the global one
     * that Pimcore's `getByName()` would fall back to.
     */
    #[Test]
    public function save_does_not_overwrite_a_less_specific_setting_with_the_same_name(): void
    {
        $this->save('foo', Data::text('global-value'));
        $this->save('foo', Data::text('site-value'), siteId: 5);

        self::assertCount(2, $this->findAllByName('foo'));
        self::assertSame('global-value', $this->reader->getString('foo', siteId: 0));
        self::assertSame('site-value', $this->reader->getString('foo', siteId: 5));
    }

    #[Test]
    public function delete_does_not_delete_a_less_specific_setting_with_the_same_name(): void
    {
        $this->save('bar', Data::text('global-value'));
        $this->save('bar', Data::text('site-value'), siteId: 5);

        $this->writer->delete(new Identifier('bar', 5, null));

        self::assertCount(1, $this->findAllByName('bar'));
        self::assertSame('global-value', $this->reader->getString('bar', siteId: 0));
    }

    #[Test]
    public function delete_handles_non_existing_settings(): void
    {
        $this->writer->delete(new Identifier('does-not-exist', null, null));

        self::assertCount(0, $this->findAllByName('does-not-exist'));
    }

    #[Test]
    public function save_and_delete_accept_a_backed_enum_case_as_the_name(): void
    {
        $this->writer->save(new WebsiteSetting(new Identifier(StringBackedSettingName::Active, null, null), Data::bool(true)));

        self::assertTrue($this->reader->getBool(StringBackedSettingName::Active));

        $this->writer->delete(new Identifier(StringBackedSettingName::Active, null, null));

        self::assertNull($this->reader->getBool(StringBackedSettingName::Active));
    }

    #[Test]
    public function isStored_compares_type_and_value_of_exactly_this_setting(): void
    {
        $page = $this->createPage('stored');
        $this->save('flag', Data::bool(true));
        $this->save('text', Data::text('42'), siteId: 3);
        $this->save('page', Data::document($page));

        self::assertTrue($this->writer->isStored(new WebsiteSetting(new Identifier('flag', null, null), Data::bool(true))));
        self::assertTrue($this->writer->isStored(new WebsiteSetting(new Identifier('text', 3, null), Data::text(42))));
        self::assertTrue($this->writer->isStored(new WebsiteSetting(new Identifier('page', null, null), Data::document($page))));

        self::assertFalse($this->writer->isStored(new WebsiteSetting(new Identifier('flag', null, null), Data::bool(false))));
        self::assertFalse($this->writer->isStored(new WebsiteSetting(new Identifier('text', null, null), Data::text('42'))));
        self::assertFalse($this->writer->isStored(new WebsiteSetting(new Identifier('text', 3, null), Data::text('43'))));
        self::assertFalse($this->writer->isStored(new WebsiteSetting(new Identifier('page', null, null), Data::text((string) $page->getId()))));
    }

    #[Test]
    public function getBool_returns_null_for_an_unknown_setting(): void
    {
        self::assertNull($this->reader->getBool('does-not-exist'));
        self::assertNull($this->reader->getBool('does-not-exist', siteId: 1));
    }

    /**
     * Regression test: Pimcore does not clear its runtime caches on save()/delete().
     */
    #[Test]
    public function reads_reflect_a_write_within_the_same_request(): void
    {
        $this->save('active', Data::bool(true));
        self::assertTrue($this->reader->getBool('active'));
        self::assertTrue($this->reader->getBool('active', siteId: 0));

        $this->save('active', Data::bool(false));
        self::assertFalse($this->reader->getBool('active'));
        self::assertFalse($this->reader->getBool('active', siteId: 0));

        $this->writer->delete(new Identifier('active', null, null));
        self::assertNull($this->reader->getBool('active'));
        self::assertNull($this->reader->getBool('active', siteId: 0));
    }

    /**
     * Regression test: Pimcore caches which row a name, site and language resolved to, also after a fallback.
     */
    #[Test]
    public function a_direct_read_reflects_a_more_specific_setting_saved_after_a_fallback(): void
    {
        $this->save('fallback', Data::text('global-value'));
        self::assertSame('global-value', $this->reader->getString('fallback', siteId: 5));

        $this->save('fallback', Data::text('site-value'), siteId: 5);

        self::assertSame('site-value', $this->reader->getString('fallback', siteId: 5));
    }

    #[Test]
    public function getString_reads_a_language_with_a_fallback(): void
    {
        $this->save('shop_name', Data::text('Foo Shop'), language: 'en');
        $this->save('shop_name', Data::text('Foo Laden'), language: 'de');

        self::assertSame('Foo Laden', $this->reader->getString('shop_name', 'de'));
        self::assertSame('Foo Shop', $this->reader->getString('shop_name', 'fr', fallbackLanguage: 'en'));
    }

    #[Test]
    public function getAsset_resolves_the_saved_asset(): void
    {
        $asset = new Asset();
        $asset->setFilename('logo.jpg');
        $asset->setData('binary-data');
        $asset->setParentId(1);
        $asset->save();

        $this->save('logo', Data::asset($asset));

        self::assertSame($asset->getId(), $this->reader->getAsset('logo')?->getId());
        self::assertSame($asset->getId(), $this->reader->getAsset('logo', siteId: 0)?->getId());
    }

    #[Test]
    public function getDocument_resolves_the_saved_document(): void
    {
        $document = $this->createPage('imprint');

        $this->save('imprint', Data::document($document));

        self::assertSame($document->getId(), $this->reader->getDocument('imprint')?->getId());
        self::assertSame($document->getId(), $this->reader->getDocument('imprint', siteId: 0)?->getId());
    }

    #[Test]
    public function getObject_resolves_the_saved_object(): void
    {
        $object = new DataObject\Folder();
        $object->setKey('addresses');
        $object->setParentId(1);
        $object->save();

        $this->save('addresses', Data::object($object));

        self::assertSame($object->getId(), $this->reader->getObject('addresses')?->getId());
        self::assertSame($object->getId(), $this->reader->getObject('addresses', siteId: 0)?->getId());
    }

    #[Test]
    public function get_converts_the_value_on_both_paths(): void
    {
        $this->save('ids', Data::text('1, 2, 3'));

        self::assertSame([1, 2, 3], $this->reader->get('ids', new IntList()));
        self::assertSame([1, 2, 3], $this->reader->get('ids', new IntList(), siteId: 0));
    }

    #[Test]
    public function get_returns_null_for_an_empty_text_on_both_paths(): void
    {
        $this->save('max_items', Data::text(''));
        $this->save('ids', Data::text(null));

        self::assertNull($this->reader->get('max_items', new IntValue()));
        self::assertNull($this->reader->get('max_items', new IntValue(), siteId: 0));
        self::assertNull($this->reader->get('ids', new IntList()));
        self::assertNull($this->reader->get('ids', new IntList(), siteId: 0));
    }

    #[Test]
    public function get_resolves_an_element_of_the_class(): void
    {
        $document = $this->createPage('home');

        $this->save('home', Data::document($document));

        self::assertSame($document->getId(), $this->reader->get('home', new DocumentOf(Document\Page::class))?->getId());
    }

    #[Test]
    public function get_throws_for_an_element_of_another_class(): void
    {
        $this->save('home', Data::document($this->createPage('home')));

        $this->expectException(InvalidValue::class);
        $this->expectExceptionMessage('Invalid value of the website setting with the name "home"');

        $this->reader->get('home', new DocumentOf(Document\Link::class), siteId: 0);
    }

    private function save(string $name, Data $data, ?int $siteId = null, ?string $language = null): void
    {
        $this->writer->save(new WebsiteSetting(new Identifier($name, $siteId, $language), $data));
    }

    private function createPage(string $key): Document\Page
    {
        $page = new Document\Page();
        $page->setKey($key);
        $page->setParentId(1);
        $page->save();

        return $page;
    }

    /**
     * @return list<PimcoreWebsiteSetting>
     */
    private function findAllByName(string $name): array
    {
        $listing = new PimcoreWebsiteSetting\Listing();
        $listing->setCondition('name = ?', [$name]);

        return array_values($listing->load());
    }
}
