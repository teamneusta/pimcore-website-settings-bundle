<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\PimcoreWebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingRepository;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingWriteRepository;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('.neusta_pimcore_website_settings.website_config', PimcoreWebsiteConfig::class);

    $services->set('.neusta_pimcore_website_settings.repository', WebsiteSettingRepository::class)
        ->arg('$config', service('.neusta_pimcore_website_settings.website_config'));

    // separate ids, so the reader can be decorated on its own
    $services->alias('neusta_pimcore_website_settings.reader', '.neusta_pimcore_website_settings.repository');
    $services->alias(WebsiteSettingReader::class, 'neusta_pimcore_website_settings.reader');

    $services->alias('neusta_pimcore_website_settings.write_repository', '.neusta_pimcore_website_settings.repository');
    $services->alias(WebsiteSettingWriteRepository::class, 'neusta_pimcore_website_settings.write_repository');

    $services->set('neusta_pimcore_website_settings.catalog', SettingCatalog::class)
        ->arg('$enums', abstract_arg('the configured enums, set by the extension'));
    $services->alias(SettingCatalog::class, 'neusta_pimcore_website_settings.catalog');
};
