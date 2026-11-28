<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection;

use Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass\ReplacePimcoreWebsiteConfigFunctionPass;
use Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass\ValidateSettingCatalogPass;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\ConfigurableExtension;

/**
 * @internal
 */
final class NeustaPimcoreWebsiteSettingsExtension extends ConfigurableExtension
{
    /**
     * @param array{
     *     enums: list<string>,
     *     environments: list<string>,
     *     verify_getters: bool|null,
     *     restrict_environments: bool,
     *     events: bool,
     *     validate_on_save: bool,
     *     pimcore_website_config: 'allow'|'deprecate'|'remove',
     * } $mergedConfig
     */
    #[\Override]
    protected function loadInternal(array $mergedConfig, ContainerBuilder $container): void
    {
        $loader = new PhpFileLoader($container, new FileLocator(\dirname(__DIR__, 2) . '/config'));

        $loader->load('services.php');

        if ($mergedConfig['restrict_environments']) {
            $loader->load('services_restrict_environments.php');
        }

        if ($mergedConfig['events']) {
            $loader->load('services_events.php');
        }

        if ($mergedConfig['verify_getters'] ?? $container->getParameter('kernel.debug')) {
            $loader->load('services_verify_getters.php');
        }

        if ($mergedConfig['validate_on_save']) {
            $loader->load('services_validate_on_save.php');
        }

        // removed by the RemoveProfilerServicesPass if there is no profiler
        $loader->load('services_profiler.php');
        $container->getDefinition('.neusta_pimcore_website_settings.profiler.data_collector')
            ->setArgument('$restrictEnvironments', $mergedConfig['restrict_environments']);

        // the Admin UI Classic is optional, it is not installable with Pimcore 2026
        $bundles = $container->getParameter('kernel.bundles');
        if (\is_array($bundles) && isset($bundles['PimcoreAdminBundle'])) {
            $loader->load('services_admin_classic.php');
        }

        if (\is_array($bundles) && isset($bundles['TwigBundle'])) {
            $loader->load('services_twig.php');

            // a build parameter, only needed to replace Pimcore's Twig function
            $container->setParameter(ReplacePimcoreWebsiteConfigFunctionPass::MODE_PARAMETER, $mergedConfig['pimcore_website_config']);
        }

        $container->getDefinition('.neusta_pimcore_website_settings.catalog')
            ->setArgument('$enums', $mergedConfig['enums']);

        // a build parameter, only needed to validate the catalog
        $container->setParameter(ValidateSettingCatalogPass::ENVIRONMENTS_PARAMETER, $mergedConfig['environments']);
    }
}
