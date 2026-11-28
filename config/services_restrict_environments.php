<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\EnvironmentRestrictingWebsiteSettingReader;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    // inside the defaults (15) and the events (10), so they see the restricted value
    $services->set('.neusta_pimcore_website_settings.reader.restrict_environments', EnvironmentRestrictingWebsiteSettingReader::class)
        ->decorate('neusta_pimcore_website_settings.reader', priority: 20)
        ->arg('$inner', service('.inner'))
        ->arg('$catalog', service('.neusta_pimcore_website_settings.catalog'))
        ->arg('$environment', param('kernel.environment'))
        ->arg('$logger', service('logger')->nullOnInvalid())
        ->tag('monolog.logger', ['channel' => 'website_settings']);
};
