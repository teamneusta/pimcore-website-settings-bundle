<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\AddShopSettingsMigration;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingRepository;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;
use Psr\Log\NullLogger;

final class AddWebsiteSettingsMigrationTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    private AddShopSettingsMigration $migration;
    private WebsiteSettingRepository $repository;

    #[\Override]
    protected function setUp(): void
    {
        $connection = self::bootKernel()->getContainer()->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);

        $this->migration = new AddShopSettingsMigration($connection, new NullLogger());
        $this->repository = new WebsiteSettingRepository();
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

        self::assertSame('42', $this->repository->getString(ShopSetting::MaxItems, siteId: 0));
        self::assertSame('Foo Laden', $this->repository->getString(ShopSetting::ShopName, 'de', siteId: 0));
        self::assertTrue($this->repository->getBool('legacy_flag', siteId: 3));
    }

    #[Test]
    public function down_keeps_a_changed_value(): void
    {
        $this->migration->up(self::createStub(Schema::class));
        $this->repository->save(new WebsiteSetting(new Identifier(ShopSetting::MaxItems, null, null), Data::text('7')));

        $this->migration->down(self::createStub(Schema::class));

        self::assertSame('7', $this->repository->getString(ShopSetting::MaxItems));
        self::assertFalse($this->repository->exists(new Identifier(ShopSetting::ShopName, null, 'de')));
    }

    #[Test]
    public function down_deletes_the_settings(): void
    {
        $this->migration->up(self::createStub(Schema::class));
        $this->migration->down(self::createStub(Schema::class));

        self::assertFalse($this->repository->exists(new Identifier(ShopSetting::MaxItems, null, null)));
        self::assertFalse($this->repository->exists(new Identifier(ShopSetting::ShopName, null, 'de')));
        self::assertFalse($this->repository->exists(new Identifier('legacy_flag', 3, null)));
    }
}
