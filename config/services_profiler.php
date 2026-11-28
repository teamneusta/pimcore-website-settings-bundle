<?php declare(strict_types=1);

use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\TraceWritesListener;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\TracingWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\WebsiteSettingsDataCollector;
use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\WebsiteSettingTrace;
use Pimcore\Event\WebsiteSettingEvents;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/*
 * Removed by the RemoveProfilerServicesPass if there is no profiler.
 */
return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->set('.neusta_pimcore_website_settings.profiler.trace', WebsiteSettingTrace::class)
        ->arg('$projectDir', param('kernel.project_dir'));

    // outside all other decorators, to also see the reads they reject
    $services->set('.neusta_pimcore_website_settings.reader.trace', TracingWebsiteSettingReader::class)
        ->decorate('neusta_pimcore_website_settings.reader', priority: -100)
        ->arg('$inner', service('.inner'))
        ->arg('$trace', service('.neusta_pimcore_website_settings.profiler.trace'));

    // before the validation on save (0), to also see the writes it rejects
    $services->set('.neusta_pimcore_website_settings.profiler.trace_writes', TraceWritesListener::class)
        ->arg('$trace', service('.neusta_pimcore_website_settings.profiler.trace'))
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::PRE_ADD, 'method' => 'onPreAdd', 'priority' => 100])
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::PRE_UPDATE, 'method' => 'onPreUpdate', 'priority' => 100])
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::PRE_DELETE, 'method' => 'onPreDelete', 'priority' => 100])
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::POST_ADD, 'method' => 'onPostWrite'])
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::POST_UPDATE, 'method' => 'onPostWrite'])
        ->tag('kernel.event_listener', ['event' => WebsiteSettingEvents::POST_DELETE, 'method' => 'onPostWrite']);

    $services->set('.neusta_pimcore_website_settings.profiler.data_collector', WebsiteSettingsDataCollector::class)
        ->arg('$trace', service('.neusta_pimcore_website_settings.profiler.trace'))
        ->arg('$catalog', service('.neusta_pimcore_website_settings.catalog'))
        ->arg('$translator', service('translator'))
        ->arg('$environment', param('kernel.environment'))
        ->arg('$restrictEnvironments', abstract_arg('whether the environment restriction is enabled, set by the extension'))
        ->tag('data_collector', ['id' => WebsiteSettingsDataCollector::NAME, 'template' => WebsiteSettingsDataCollector::TEMPLATE]);
};
