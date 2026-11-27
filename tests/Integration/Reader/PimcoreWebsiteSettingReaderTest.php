<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Reader;

use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DocumentOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;
use Pimcore\Model\Site;
use Pimcore\Test\KernelTestCase;

final class PimcoreWebsiteSettingReaderTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    private WebsiteSettingReader $reader;
    private WebsiteSettingWriter $writer;

    #[\Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $reader = self::getContainer()->get('test.website_setting_reader');
        $writer = self::getContainer()->get('test.website_setting_writer');
        self::assertInstanceOf(WebsiteSettingReader::class, $reader);
        self::assertInstanceOf(WebsiteSettingWriter::class, $writer);

        $this->reader = $reader;
        $this->writer = $writer;
    }

    #[\Override]
    protected function tearDown(): void
    {
        // Pimcore has no API to leave a site
        (new \ReflectionProperty(Site::class, 'currentSite'))->setValue(null, null);

        parent::tearDown();
    }

    #[Test]
    public function getBool_returns_null_for_an_unknown_setting(): void
    {
        self::assertNull($this->reader->getBool('does-not-exist'));
        self::assertNull($this->reader->getBool('does-not-exist', siteId: 1));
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
    public function getString_falls_back_to_another_language_within_the_current_site(): void
    {
        $rootId = $this->createPage('site')->getId();
        self::assertNotNull($rootId);

        $site = new Site();
        $site->setRootId($rootId);
        $site->setDomains(['shop.example.com']);
        $site->save();
        $siteId = $site->getId();
        self::assertNotNull($siteId);

        $this->save('shop_name', Data::text('Foo Shop'));
        $this->save('shop_name', Data::text('Foo Laden'), $siteId, 'de');

        Site::setCurrentSite($site);

        self::assertSame('Foo Laden', $this->reader->getString('shop_name', 'de'));
        self::assertSame('Foo Laden', $this->reader->getString('shop_name', 'de', fallbackLanguage: 'en'));
    }

    #[Test]
    public function getBool_and_getString_read_a_setting_without_data_alike_on_both_paths(): void
    {
        $this->save('flag', Data::bool(null));
        $this->save('shop_name', Data::text(null));

        self::assertFalse($this->reader->getBool('flag'));
        self::assertFalse($this->reader->getBool('flag', siteId: 0));
        self::assertSame('', $this->reader->getString('shop_name'));
        self::assertSame('', $this->reader->getString('shop_name', siteId: 0));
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
}
