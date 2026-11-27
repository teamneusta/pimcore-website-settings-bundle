<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass;

use Neusta\Pimcore\WebsiteSettingsBundle\Twig\PimcoreWebsiteConfigExtension;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Removes Pimcore's Twig function `pimcore_website_config()`, or replaces it with a deprecated one,
 * as configured in `pimcore_website_config`.
 *
 * Runs before the Twig extensions are collected.
 *
 * @internal
 */
final class ReplacePimcoreWebsiteConfigFunctionPass implements CompilerPassInterface
{
    public const string MODE_PARAMETER = '.neusta_pimcore_website_settings.pimcore_website_config';
    public const int PRIORITY = 10;

    // the service id of Pimcore's extension, a string since the class is internal
    private const string PIMCORE_EXTENSION = 'Pimcore\\Twig\\Extension\\WebsiteConfigExtension';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter(self::MODE_PARAMETER)) {
            return;
        }

        $mode = $container->getParameter(self::MODE_PARAMETER);
        if ('allow' === $mode) {
            return;
        }

        $container->removeDefinition(self::PIMCORE_EXTENSION);

        $container->register('.neusta_pimcore_website_settings.twig.pimcore_website_config', PimcoreWebsiteConfigExtension::class)
            ->setArgument('$removed', 'remove' === $mode)
            ->addTag('twig.extension');
    }
}
