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
                ->booleanNode('verify_getters')
                    ->info('Fails if a described setting is read with a getter or format that does not fit it; defaults to kernel.debug.')
                    ->defaultNull()
                ->end()
                ->booleanNode('restrict_environments')
                    ->info('Ignores a described setting outside of its environments.')
                    ->defaultTrue()
                ->end()
                ->booleanNode('events')
                    ->info('Dispatches a WebsiteSettingReadEvent with every value read.')
                    ->defaultTrue()
                ->end()
                ->enumNode('pimcore_website_config')
                    ->info('What to do with Pimcore\'s Twig function pimcore_website_config(), which bypasses the bundle: "allow" it, "deprecate" it in favor of website_settings(), or "remove" it.')
                    ->values(['allow', 'deprecate', 'remove'])
                    ->defaultValue('allow')
                ->end()
                ->booleanNode('validate_on_save')
                    ->info('Rejects saving a described setting with an error of the audit, e.g. a wrong type or an invalid value.')
                    ->defaultTrue()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
