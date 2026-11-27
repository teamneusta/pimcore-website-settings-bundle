<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Writer;

use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\StringBackedSettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\PimcoreWebsiteSettingWriter;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Event\WebsiteSettingEvents;
use Pimcore\Model\Document;
use Pimcore\Model\WebsiteSetting as PimcoreWebsiteSetting;
use Pimcore\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class PimcoreWebsiteSettingWriterTest extends KernelTestCase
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
    public function find_returns_exactly_the_stored_setting(): void
    {
        $page = $this->createPage('found');
        $this->save('flag', Data::bool(true));
        $this->save('page', Data::document($page), siteId: 3);

        self::assertEquals(new WebsiteSetting(new Identifier('flag', null, null), Data::bool(true)), $this->finder()->find(new Identifier('flag', null, null)));
        self::assertEquals(new WebsiteSetting(new Identifier('page', 3, null), Data::document($page)), $this->finder()->find(new Identifier('page', 3, null)));
        self::assertNull($this->finder()->find(new Identifier('page', null, null)));
    }

    private function finder(): PimcoreWebsiteSettingWriter
    {
        return new PimcoreWebsiteSettingWriter();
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
     * Regression test: Pimcore's listing returns the instances of its runtime cache, which the writer changes.
     */
    #[Test]
    public function reads_ignore_a_save_that_was_rejected(): void
    {
        $this->save('active', Data::bool(true));
        self::assertTrue($this->reader->getBool('active'));
        self::failOn(WebsiteSettingEvents::PRE_UPDATE);

        try {
            $this->save('active', Data::bool(false));
            self::fail('The save was not rejected.');
        } catch (\RuntimeException) {
        }

        self::assertTrue($this->reader->getBool('active'));
        self::assertTrue($this->reader->getBool('active', siteId: 0));
    }

    #[Test]
    public function reads_reflect_a_delete_that_failed_after_the_row_was_deleted(): void
    {
        $this->save('active', Data::bool(true));
        self::assertTrue($this->reader->getBool('active'));
        self::failOn(WebsiteSettingEvents::POST_DELETE);

        try {
            $this->writer->delete(new Identifier('active', null, null));
            self::fail('The delete did not fail.');
        } catch (\RuntimeException) {
        }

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

    private static function failOn(string $event): void
    {
        $dispatcher = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);

        $dispatcher->addListener($event, static fn () => throw new \RuntimeException('The listener fails.'));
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
