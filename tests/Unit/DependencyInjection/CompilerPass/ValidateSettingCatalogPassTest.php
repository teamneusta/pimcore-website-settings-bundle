<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\DependencyInjection\CompilerPass;

use Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass\ValidateSettingCatalogPass;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidSettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\DuplicateSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\SettingWithInvalidAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\SettingWithInvalidProjectAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\SettingWithoutAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\UndescribedSetting;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ValidateSettingCatalogPassTest extends TestCase
{
    /**
     * @param list<string>      $enums
     * @param list<string>|null $environments
     */
    private static function process(array $enums, ?array $environments = null, ?string $kernelEnvironment = null): ContainerBuilder
    {
        $container = new ContainerBuilder();
        if (null !== $kernelEnvironment) {
            $container->setParameter('kernel.environment', $kernelEnvironment);
        }

        $container->register('.neusta_pimcore_website_settings.catalog', SettingCatalog::class)->setArgument('$enums', $enums);

        if (null !== $environments) {
            $container->setParameter(ValidateSettingCatalogPass::ENVIRONMENTS_PARAMETER, $environments);
        }

        (new ValidateSettingCatalogPass())->process($container);

        return $container;
    }

    #[Test]
    public function it_accepts_described_enums(): void
    {
        $this->expectNotToPerformAssertions();

        self::process([ShopSetting::class], ['dev', 'prod']);
    }

    #[Test]
    public function it_does_nothing_without_the_catalog(): void
    {
        $this->expectNotToPerformAssertions();

        (new ValidateSettingCatalogPass())->process(new ContainerBuilder());
    }

    #[Test]
    public function it_tracks_the_enum_files(): void
    {
        $file = (string) (new \ReflectionClass(ShopSetting::class))->getFileName();

        self::assertContainsEquals(new FileResource($file), self::process([ShopSetting::class])->getResources());
    }

    #[Test]
    public function it_rejects_an_enum_without_the_interface(): void
    {
        $this->expectException(InvalidSettingCatalog::class);

        self::process([UndescribedSetting::class]);
    }

    #[Test]
    public function it_rejects_a_name_used_twice(): void
    {
        $this->expectException(InvalidSettingCatalog::class);

        self::process([ShopSetting::class, DuplicateSetting::class]);
    }

    #[Test]
    public function it_rejects_a_case_without_attribute(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage(\sprintf('The website setting "%s::Foo" is not described correctly: ', SettingWithoutAttribute::class));

        self::process([SettingWithoutAttribute::class]);
    }

    #[Test]
    public function it_rejects_an_invalid_attribute(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage(\sprintf('The website setting "%s::Foo" is not described correctly: A website setting needs a description.', SettingWithInvalidAttribute::class));

        self::process([SettingWithInvalidAttribute::class]);
    }

    #[Test]
    public function it_rejects_an_invalid_attribute_of_the_project(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage(\sprintf('The website setting "%s::Foo" is not described correctly: The cache lifetime must be positive.', SettingWithInvalidProjectAttribute::class));

        self::process([SettingWithInvalidProjectAttribute::class]);
    }

    #[Test]
    public function it_rejects_an_unknown_environment(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage(\sprintf(
            'The website setting "%s::MaintenanceMode" is restricted to the unknown environment(s) "prod", expected some of "dev", "test".',
            ShopSetting::class,
        ));

        self::process([ShopSetting::class], ['dev', 'test']);
    }

    #[Test]
    public function it_rejects_a_kernel_environment_missing_in_the_list(): void
    {
        $this->expectException(InvalidSettingCatalog::class);
        $this->expectExceptionMessage('The kernel environment "test" is not one of the environments "dev", "prod" of the website settings.');

        self::process([ShopSetting::class], ['dev', 'prod'], 'test');
    }

    #[Test]
    public function it_accepts_a_kernel_environment_in_the_list(): void
    {
        $this->expectNotToPerformAssertions();

        self::process([ShopSetting::class], ['dev', 'prod'], 'prod');
    }

    #[Test]
    public function it_accepts_any_environment_without_a_list(): void
    {
        $this->expectNotToPerformAssertions();

        self::process([ShopSetting::class], []);
    }
}
