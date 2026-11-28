<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\EventDispatchingWebsiteSettingReader;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('.neusta_pimcore_website_settings.reader.events', EventDispatchingWebsiteSettingReader::class)
        ->decorate('neusta_pimcore_website_settings.reader', priority: 10)
        ->arg('$inner', service('.inner'))
        ->arg('$catalog', service('.neusta_pimcore_website_settings.catalog'))
        ->arg('$eventDispatcher', service('event_dispatcher'));
};
