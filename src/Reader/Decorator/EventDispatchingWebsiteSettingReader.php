<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\AbstractWebsiteSettingReaderDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReadEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Dispatches a {@see WebsiteSettingReadEvent} with every value read, if anyone listens.
 *
 * @internal
 */
final class EventDispatchingWebsiteSettingReader extends AbstractWebsiteSettingReaderDecorator
{
    public function __construct(
        WebsiteSettingReader $inner,
        SettingCatalog $catalog,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
        parent::__construct($inner, $catalog);
    }

    /**
     * @template T
     *
     * @param T $value
     *
     * @return T|null
     */
    #[\Override]
    protected function afterRead(ReadContext $context, mixed $value): mixed
    {
        if ($this->eventDispatcher->hasListeners(WebsiteSettingReadEvent::class)) {
            $this->eventDispatcher->dispatch(new WebsiteSettingReadEvent($context, $value));
        }

        return $value;
    }
}
