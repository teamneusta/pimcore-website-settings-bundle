<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\AddShopSettingsMigration;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\PimcoreWebsiteSettingWriter;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;
use Psr\Log\NullLogger;

final class AddWebsiteSettingsMigrationTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    private AddShopSettingsMigration $migration;
    private PimcoreWebsiteSettingReader $reader;
    private PimcoreWebsiteSettingWriter $writer;

    #[\Override]
    protected function setUp(): void
    {
        $connection = self::bootKernel()->getContainer()->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);

        $this->migration = new AddShopSettingsMigration($connection, new NullLogger());
        $this->reader = new PimcoreWebsiteSettingReader();
        $this->writer = new PimcoreWebsiteSettingWriter();
    }

    #[Test]
    public function the_description_lists_the_settings(): void
    {
        self::assertSame(
            'Adds the website settings "max_items", "shop_name" (language "de"), "legacy_flag" (site 3).',
            $this->migration->getDescription(),
        );
    }

    #[Test]
    public function up_adds_the_settings(): void
    {
        $this->migration->up(self::createStub(Schema::class));

        self::assertSame('42', $this->reader->getString(ShopSetting::MaxItems, siteId: 0));
        self::assertSame('Foo Laden', $this->reader->getString(ShopSetting::ShopName, 'de', siteId: 0));
        self::assertTrue($this->reader->getBool('legacy_flag', siteId: 3));
    }

    #[Test]
    public function down_keeps_a_changed_value(): void
    {
        $this->migration->up(self::createStub(Schema::class));
        $this->writer->save(new WebsiteSetting(new Identifier(ShopSetting::MaxItems, null, null), Data::text('7')));

        $this->migration->down(self::createStub(Schema::class));

        self::assertSame('7', $this->reader->getString(ShopSetting::MaxItems));
        self::assertFalse($this->writer->exists(new Identifier(ShopSetting::ShopName, null, 'de')));
    }

    #[Test]
    public function down_deletes_the_settings(): void
    {
        $this->migration->up(self::createStub(Schema::class));
        $this->migration->down(self::createStub(Schema::class));

        self::assertFalse($this->writer->exists(new Identifier(ShopSetting::MaxItems, null, null)));
        self::assertFalse($this->writer->exists(new Identifier(ShopSetting::ShopName, null, 'de')));
        self::assertFalse($this->writer->exists(new Identifier('legacy_flag', 3, null)));
    }
}
