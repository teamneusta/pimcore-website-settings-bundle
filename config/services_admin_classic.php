<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\AddAdminScriptsListener;
use Pimcore\Event\BundleManagerEvents;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('.neusta_pimcore_website_settings.admin.add_scripts', AddAdminScriptsListener::class)
        ->tag('kernel.event_listener', ['event' => BundleManagerEvents::JS_PATHS]);
};
