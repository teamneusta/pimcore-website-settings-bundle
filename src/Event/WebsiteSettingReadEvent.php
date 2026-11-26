<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Event;

use Neusta\Pimcore\WebsiteSettingsBundle\ReadContext;

/**
 * Dispatched after a website setting is read, with the value the reader returns, e.g. to tag the HTTP cache.
 */
final readonly class WebsiteSettingReadEvent
{
    public function __construct(
        public ReadContext $context,
        public mixed $value,
    ) {
    }
}
