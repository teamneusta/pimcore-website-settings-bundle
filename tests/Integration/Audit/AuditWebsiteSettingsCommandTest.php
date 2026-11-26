<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Audit;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Model\DataObject;
use Pimcore\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

// stores invalid values to audit them, which saving would reject
#[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ShopSetting::class], 'validate_on_save' => false])]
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

    #[Test]
    public function it_reports_as_json(): void
    {
        self::saveValidSettings();
        self::save(ShopSetting::MaxItems, Data::text('many'));

        $tester = $this->execute(['--format' => 'json']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame(
            [['severity' => 'error', 'setting' => 'max_items', 'message' => 'Has an invalid value: Expected an integer.']],
            json_decode($tester->getDisplay(), true, flags: \JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function it_reports_as_gitlab_code_quality_report(): void
    {
        self::saveValidSettings();
        self::save(ShopSetting::MaxItems, Data::text('many'));

        $issues = json_decode($this->execute(['--format' => 'gitlab'])->getDisplay(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($issues);
        self::assertCount(1, $issues);
        self::assertIsArray($issues[0]);
        self::assertSame('Website setting "max_items": Has an invalid value: Expected an integer.', $issues[0]['description']);
        self::assertSame('major', $issues[0]['severity']);
        self::assertIsArray($issues[0]['location']);
        self::assertIsString($issues[0]['location']['path']);
        self::assertStringEndsWith('tests/Fixtures/Catalog/ShopSetting.php', $issues[0]['location']['path']);
    }

    #[Test]
    public function it_reports_as_github_annotations(): void
    {
        self::saveValidSettings();
        self::save('unknown', Data::text('foo'));

        $tester = $this->execute(['--format' => 'github']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertMatchesRegularExpression(
            '~^::warning file=.*tests/Fixtures/Catalog/ShopSetting.php,line=1,col=0::Website setting "unknown": Is stored, but not described.$~',
            trim($tester->getDisplay()),
        );
    }

    #[Test]
    public function it_rejects_an_unknown_format(): void
    {
        self::assertSame(Command::INVALID, $this->execute(['--format' => 'xml'])->getStatusCode());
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
        $writer = self::getContainer()->get('test.website_setting_writer');
        self::assertInstanceOf(WebsiteSettingWriter::class, $writer);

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
