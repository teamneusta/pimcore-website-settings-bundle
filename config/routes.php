<?php declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/*
 * The JSON endpoint of the backend documentation; import it within the admin firewall, e.g. with the prefix "/admin".
 */
return static function (RoutingConfigurator $routes): void {
    $routes->add('neusta_pimcore_website_settings_docs', '/website-settings/docs')
        ->controller('.neusta_pimcore_website_settings.controller.docs')
        ->methods(['GET'])
        ->options(['expose' => true]);
};
