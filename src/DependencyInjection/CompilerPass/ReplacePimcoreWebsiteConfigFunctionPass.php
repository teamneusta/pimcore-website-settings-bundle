<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Replaces Pimcore's Twig function `pimcore_website_config()` with the bundle's deprecated or removed one,
 * or keeps it and removes the bundle's, as configured in `pimcore_website_config`.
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
    private const string EXTENSION = '.neusta_pimcore_website_settings.twig.pimcore_website_config';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter(self::MODE_PARAMETER)) {
            return;
        }

        $mode = $container->getParameter(self::MODE_PARAMETER);
        if ('allow' === $mode) {
            $container->removeDefinition(self::EXTENSION);

            return;
        }

        $container->removeDefinition(self::PIMCORE_EXTENSION);
        $container->getDefinition(self::EXTENSION)->setArgument('$removed', 'remove' === $mode);
    }
}
