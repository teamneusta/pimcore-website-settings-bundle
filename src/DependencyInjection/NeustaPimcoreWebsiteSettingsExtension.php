<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection;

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
     * @param array<mixed> $mergedConfig
     */
    #[\Override]
    protected function loadInternal(array $mergedConfig, ContainerBuilder $container): void
    {
        /** @var array{enums: list<string>, environments: list<string>, verify_getters: bool|null, restrict_environments: bool, events: bool} $mergedConfig */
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

        $container->getDefinition('neusta_pimcore_website_settings.catalog')
            ->setArgument('$enums', $mergedConfig['enums']);

        // a build parameter, only needed to validate the catalog
        $container->setParameter(ValidateSettingCatalogPass::ENVIRONMENTS_PARAMETER, $mergedConfig['environments']);
    }
}
