<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle;

use Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass\RemoveProfilerServicesPass;
use Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass\ReplacePimcoreWebsiteConfigFunctionPass;
use Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass\ValidateSettingCatalogPass;
use Pimcore\Extension\Bundle\AbstractPimcoreBundle;
use Pimcore\Extension\Bundle\Traits\PackageVersionTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class NeustaPimcoreWebsiteSettingsBundle extends AbstractPimcoreBundle
{
    use PackageVersionTrait;

    #[\Override]
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new ValidateSettingCatalogPass());
        $container->addCompilerPass(new RemoveProfilerServicesPass());
        $container->addCompilerPass(new ReplacePimcoreWebsiteConfigFunctionPass(), priority: ReplacePimcoreWebsiteConfigFunctionPass::PRIORITY);
    }
}
