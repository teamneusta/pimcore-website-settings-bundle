<?php declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/*
 * The JSON endpoint of the backend documentation, loaded by Pimcore automatically.
 * Below "/admin", so it is within the firewall of the Admin UI Classic.
 */
return static function (RoutingConfigurator $routes): void {
    $routes->add('neusta_pimcore_website_settings_docs', '/admin/neusta/website-settings/docs')
        ->controller('.neusta_pimcore_website_settings.controller.docs')
        ->methods(['GET'])
        ->options(['expose' => true]);
};
