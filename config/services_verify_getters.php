<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\GetterVerifyingWebsiteSettingReader;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    // outside the other decorators (only the tracing of the profiler is further out), so a wrong call fails before anything is read
    $services->set('.neusta_pimcore_website_settings.reader.verify_getters', GetterVerifyingWebsiteSettingReader::class)
        ->decorate('neusta_pimcore_website_settings.reader', priority: 0)
        ->arg('$inner', service('.inner'))
        ->arg('$catalog', service('.neusta_pimcore_website_settings.catalog'));
};
