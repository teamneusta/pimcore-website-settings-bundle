<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @internal
 */
final class Configuration implements ConfigurationInterface
{
    #[\Override]
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('neusta_pimcore_website_settings');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('enums')
                    ->info('The enums of website settings, each implementing DescribedWebsiteSetting.')
                    ->example(['App\WebsiteSetting'])
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
                ->arrayNode('environments')
                    ->info('The kernel environments a setting may be restricted to; if given, the restrictions are validated against it.')
                    ->example(['dev', 'test', 'prod'])
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
