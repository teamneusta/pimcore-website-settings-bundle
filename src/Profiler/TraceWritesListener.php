<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Profiler;

use Pimcore\Event\Model\WebsiteSettingEvent;

/**
 * Records the website settings Pimcore saves or deletes for the profiler, whoever saves them:
 * the writer, the backend, a migration or Pimcore's API. A write that never completes was rejected or failed.
 *
 * @internal
 */
final readonly class TraceWritesListener
{
    public function __construct(
        private WebsiteSettingTrace $trace,
    ) {
    }

    public function onPreAdd(WebsiteSettingEvent $event): void
    {
        $this->trace->startWrite($event->getWebsiteSetting(), 'add');
    }

    public function onPreUpdate(WebsiteSettingEvent $event): void
    {
        $this->trace->startWrite($event->getWebsiteSetting(), 'update');
    }

    public function onPreDelete(WebsiteSettingEvent $event): void
    {
        $this->trace->startWrite($event->getWebsiteSetting(), 'delete');
    }

    public function onPostWrite(WebsiteSettingEvent $event): void
    {
        $this->trace->completeWrite($event->getWebsiteSetting());
    }
}
