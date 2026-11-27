<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Removes the tracing of the profiler if there is none, e.g. without the WebProfilerBundle or with it disabled.
 *
 * @internal
 */
final class RemoveProfilerServicesPass implements CompilerPassInterface
{
    public const SERVICES = [
        '.neusta_pimcore_website_settings.profiler.trace',
        '.neusta_pimcore_website_settings.reader.trace',
        '.neusta_pimcore_website_settings.profiler.trace_writes',
        '.neusta_pimcore_website_settings.profiler.data_collector',
    ];

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition('profiler')) {
            return;
        }

        foreach (self::SERVICES as $id) {
            $container->removeDefinition($id);
        }
    }
}
