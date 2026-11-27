<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\AuditWebsiteSettingsCommand;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\FindingLocator;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\PimcoreStoredSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\RowAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\WebsiteSettingDocs;
use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\WebsiteSettingDocsController;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\PimcoreWebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\DefaultingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\DeprecationTriggeringWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\PimcoreWebsiteSettingWriter;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSettingWriter;
use Pimcore\Security\User\TokenStorageUserResolver;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('.neusta_pimcore_website_settings.website_config', PimcoreWebsiteConfig::class);

    // decorated by the decorators of the reader
    $services->set('neusta_pimcore_website_settings.reader', PimcoreWebsiteSettingReader::class)
        ->arg('$config', service('.neusta_pimcore_website_settings.website_config'));
    $services->alias(WebsiteSettingReader::class, 'neusta_pimcore_website_settings.reader');

    // outside the environment restriction (20), so a restricted setting falls back to its default
    $services->set('.neusta_pimcore_website_settings.reader.defaults', DefaultingWebsiteSettingReader::class)
        ->decorate('neusta_pimcore_website_settings.reader', priority: 15)
        ->arg('$inner', service('.inner'))
        ->arg('$catalog', service('neusta_pimcore_website_settings.catalog'));

    // the innermost decorator, so reading a deprecated setting triggers it also outside its environments
    $services->set('.neusta_pimcore_website_settings.reader.deprecations', DeprecationTriggeringWebsiteSettingReader::class)
        ->decorate('neusta_pimcore_website_settings.reader', priority: 25)
        ->arg('$inner', service('.inner'))
        ->arg('$catalog', service('neusta_pimcore_website_settings.catalog'));

    $services->set('neusta_pimcore_website_settings.writer', PimcoreWebsiteSettingWriter::class)
        ->arg('$config', service('.neusta_pimcore_website_settings.website_config'));
    $services->alias(WebsiteSettingWriter::class, 'neusta_pimcore_website_settings.writer');

    $services->set('neusta_pimcore_website_settings.catalog', SettingCatalog::class)
        ->arg('$enums', abstract_arg('the configured enums, set by the extension'));
    $services->alias(SettingCatalog::class, 'neusta_pimcore_website_settings.catalog');

    $services->set('neusta_pimcore_website_settings.auditor', WebsiteSettingAuditor::class)
        ->arg('$catalog', service('neusta_pimcore_website_settings.catalog'))
        ->arg('$storedSettings', service('.neusta_pimcore_website_settings.stored_settings'))
        ->arg('$rowAuditor', service('.neusta_pimcore_website_settings.row_auditor'));
    $services->alias(WebsiteSettingAuditor::class, 'neusta_pimcore_website_settings.auditor');

    $services->set('.neusta_pimcore_website_settings.row_auditor', RowAuditor::class)
        ->arg('$environment', param('kernel.environment'));

    $services->set('.neusta_pimcore_website_settings.stored_settings', PimcoreStoredSettings::class);

    $services->set('.neusta_pimcore_website_settings.command.audit', AuditWebsiteSettingsCommand::class)
        ->arg('$auditor', service('neusta_pimcore_website_settings.auditor'))
        ->arg('$locator', inline_service(FindingLocator::class)
            ->arg('$catalog', service('neusta_pimcore_website_settings.catalog'))
            ->arg('$projectDir', param('kernel.project_dir')))
        ->tag('console.command', ['command' => AuditWebsiteSettingsCommand::NAME]);

    $services->set('.neusta_pimcore_website_settings.docs', WebsiteSettingDocs::class)
        ->arg('$catalog', service('neusta_pimcore_website_settings.catalog'))
        ->arg('$auditor', service('neusta_pimcore_website_settings.auditor'))
        ->arg('$storedSettings', service('.neusta_pimcore_website_settings.stored_settings'))
        ->arg('$translator', service('translator'));

    // the route is in config/pimcore/routing.php
    $services->set('.neusta_pimcore_website_settings.controller.docs', WebsiteSettingDocsController::class)
        ->arg('$docs', service('.neusta_pimcore_website_settings.docs'))
        ->arg('$userResolver', service(TokenStorageUserResolver::class))
        ->tag('controller.service_arguments');
};
