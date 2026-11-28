<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Twig\CurrentLanguage;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\PimcoreCurrentLanguage;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\PimcoreWebsiteConfigExtension;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\WebsiteSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\Twig\WebsiteSettingsExtension;
use Pimcore\Localization\LocaleServiceInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('neusta_pimcore_website_settings.current_language', PimcoreCurrentLanguage::class)
        ->arg('$localeService', service(LocaleServiceInterface::class));
    $services->alias(CurrentLanguage::class, 'neusta_pimcore_website_settings.current_language');

    $services->set('.neusta_pimcore_website_settings.twig.extension', WebsiteSettingsExtension::class)
        ->arg('$websiteSettings', inline_service(WebsiteSettings::class)
            ->arg('$reader', service('neusta_pimcore_website_settings.reader'))
            ->arg('$catalog', service('.neusta_pimcore_website_settings.catalog'))
            ->arg('$currentLanguage', service('neusta_pimcore_website_settings.current_language')))
        ->tag('twig.extension');

    // replaces Pimcore's pimcore_website_config() unless it is allowed, see ReplacePimcoreWebsiteConfigFunctionPass
    $services->set('.neusta_pimcore_website_settings.twig.pimcore_website_config', PimcoreWebsiteConfigExtension::class)
        ->arg('$removed', false)
        ->tag('twig.extension');
};
