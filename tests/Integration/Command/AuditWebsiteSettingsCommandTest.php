<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Command;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingWriteRepository;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Model\DataObject;
use Pimcore\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class]])]
final class AuditWebsiteSettingsCommandTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ResetDatabase;

    private Application $application;

    #[\Override]
    protected function setUp(): void
    {
        $this->application = new Application(self::bootKernel());
    }

    #[Test]
    public function it_succeeds_with_warnings_only(): void
    {
        self::saveValidSettings();
        self::save('unknown', Data::text('foo'));

        $tester = $this->execute();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('Is stored, but not described.', $tester->getDisplay());
        self::assertStringContainsString('No errors found (1 warning(s)).', $tester->getDisplay());
    }

    #[Test]
    public function it_fails_with_errors(): void
    {
        self::saveValidSettings();
        self::save(ShopSetting::MaxItems, Data::text('many'));

        $tester = $this->execute();

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Has an invalid value: Expected an integer.', $tester->getDisplay());
        self::assertStringContainsString('1 error(s) and 0 warning(s) found.', $tester->getDisplay());
    }

    #[Test]
    public function it_hides_warnings_on_request(): void
    {
        self::save(ShopSetting::MaintenanceMode, Data::bool(false));

        $tester = $this->execute(['--errors-only' => true]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Is required, but not stored.', $tester->getDisplay());
        self::assertStringNotContainsString('the fallback applies', $tester->getDisplay());
    }

    #[Test]
    public function it_resolves_the_stored_elements(): void
    {
        self::saveValidSettings();
        self::save(ShopSetting::ProductFolder, Data::object(DataObject::getById(1)), siteId: 3);

        $tester = $this->execute();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('No errors found (0 warning(s)).', $tester->getDisplay());
    }

    private static function saveValidSettings(): void
    {
        $folder = new DataObject\Folder();
        $folder->setKey('products');
        $folder->setParentId(1);
        $folder->save();

        self::save(ShopSetting::MaintenanceMode, Data::bool(false));
        self::save(ShopSetting::ShopName, Data::text('Foo Shop'));
        self::save(ShopSetting::MaxItems, Data::text('42'));
        self::save(ShopSetting::ProductFolder, Data::object($folder));
    }

    private static function save(ShopSetting|string $name, Data $data, ?int $siteId = null): void
    {
        $writer = self::getContainer()->get('test.website_setting_write_repository');
        self::assertInstanceOf(WebsiteSettingWriteRepository::class, $writer);

        $writer->save(new WebsiteSetting(new Identifier($name, $siteId, null), $data));
    }

    /**
     * @param array<string, mixed> $input
     */
    private function execute(array $input = []): CommandTester
    {
        $tester = new CommandTester($this->application->find('neusta:website-settings:audit'));
        $tester->execute($input);

        return $tester;
    }
}
