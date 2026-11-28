<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\ValidateOnSaveListener;
use Pimcore\Event\WebsiteSettingEvents;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('.neusta_pimcore_website_settings.listener.validate_on_save', ValidateOnSaveListener::class)
        ->arg('$catalog', service('.neusta_pimcore_website_settings.catalog'))
        ->arg('$rowAuditor', service('.neusta_pimcore_website_settings.row_auditor'))
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::PRE_ADD])
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::PRE_UPDATE]);
};
