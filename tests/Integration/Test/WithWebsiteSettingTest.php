<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Test;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureExtension;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\TestingFramework\ConfigurablePimcore;
use Neusta\Pimcore\TestingFramework\ResetDatabase;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\WithWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\PimcoreWebsiteSettingWriter;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Model\DataObject;
use Pimcore\Test\KernelTestCase;

final class WithWebsiteSettingTest extends KernelTestCase
{
    use ConfigurableKernel;
    use ConfigurablePimcore;
    use ResetDatabase;

    #[Test]
    #[WithWebsiteSetting(ListingSetting::PageSize, 50)]
    #[WithWebsiteSetting('greeting', 'Hallo', language: 'de')]
    public function it_stores_the_settings_for_the_test(): void
    {
        self::bootKernel();
        $reader = new PimcoreWebsiteSettingReader();

        self::assertSame(50, $reader->get(ListingSetting::PageSize, new IntValue()));
        self::assertSame('Hallo', $reader->getString('greeting', 'de'));
    }

    #[Test]
    #[WithWebsiteSetting('root_folder', [self::class, 'rootFolder'])]
    public function it_stores_the_value_returned_by_a_static_method(): void
    {
        self::bootKernel();

        self::assertSame(1, (new PimcoreWebsiteSettingReader())->getObject('root_folder')?->getId());
    }

    #[Test]
    public function it_stores_the_value_returned_by_a_closure(): void
    {
        self::bootKernel();
        $attribute = new WithWebsiteSetting('greeting', static fn (): string => 'Hallo');

        $attribute->apply();

        self::assertSame('Hallo', (new PimcoreWebsiteSettingReader())->getString('greeting'));
        $attribute->reset();
    }

    #[Test]
    #[WithWebsiteSetting('greeting', 'date')]
    public function it_does_not_call_a_string(): void
    {
        self::bootKernel();

        self::assertSame('date', (new PimcoreWebsiteSettingReader())->getString('greeting'));
    }

    #[Test]
    public function it_rejects_an_array_that_is_not_callable(): void
    {
        self::bootKernel();
        $attribute = new WithWebsiteSetting('greeting', [self::class, 'missing']);

        $this->expectExceptionObject(new \InvalidArgumentException(
            'The value of the website setting "greeting" must be a closure or a callable array like [Foo::class, \'bar\'].',
        ));

        $attribute->apply();
    }

    #[Test]
    public function it_stores_the_value_returned_by_a_method_of_an_object(): void
    {
        self::bootKernel();
        $attribute = new WithWebsiteSetting('greeting', [new \ArrayObject(['Hallo']), 'count']);

        $attribute->apply();

        self::assertSame('1', (new PimcoreWebsiteSettingReader())->getString('greeting'));
        $attribute->reset();
    }

    public static function rootFolder(): ?DataObject
    {
        return DataObject::getById(1);
    }

    #[Test]
    public function it_restores_the_previous_setting(): void
    {
        self::bootKernel();
        $writer = new PimcoreWebsiteSettingWriter();
        $writer->save(new WebsiteSetting(new Identifier('page_size', null, null), Data::text('30')));
        $attribute = new WithWebsiteSetting(ListingSetting::PageSize, 50);

        $attribute->apply();
        self::assertSame('50', (new PimcoreWebsiteSettingReader())->getString('page_size'));

        $attribute->reset();
        self::assertSame('30', (new PimcoreWebsiteSettingReader())->getString('page_size'));
    }

    #[Test]
    public function it_deletes_a_setting_that_did_not_exist(): void
    {
        self::bootKernel();
        $attribute = new WithWebsiteSetting('greeting', 'Hallo');

        $attribute->apply();
        $attribute->reset();

        self::assertFalse((new PimcoreWebsiteSettingWriter())->exists(new Identifier('greeting', null, null)));
    }

    #[Test]
    public function it_rejects_an_invalid_value_of_a_described_case(): void
    {
        self::bootKernel();
        $attribute = new WithWebsiteSetting(ListingSetting::PageSize, 'many');

        $this->expectExceptionObject(new \InvalidArgumentException('The value of the website setting "page_size" is invalid: Expected an integer.'));

        $attribute->apply();
    }

    #[Test]
    #[ConfigureExtension('neusta_pimcore_website_settings', ['enums' => [ListingSetting::class]])]
    public function it_rejects_an_invalid_value_of_a_described_name_when_it_is_saved(): void
    {
        self::bootKernel();
        $attribute = new WithWebsiteSetting('page_size', 'many');

        $this->expectException(InvalidWebsiteSetting::class);

        $attribute->apply();
    }
}
