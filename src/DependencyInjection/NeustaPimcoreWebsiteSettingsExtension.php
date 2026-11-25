<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection;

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
        $loader = new PhpFileLoader($container, new FileLocator(\dirname(__DIR__, 2) . '/config'));

        $loader->load('services.php');
    }
}
