<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\AbstractWebsiteSettingReaderDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;

/**
 * Triggers a deprecation when a setting described as deprecated is read.
 *
 * @internal
 */
final class DeprecationTriggeringWebsiteSettingReader extends AbstractWebsiteSettingReaderDecorator
{
    #[\Override]
    protected function beforeRead(ReadContext $context): void
    {
        if (null !== $reason = $context->metadata()?->deprecated) {
            @trigger_error(\sprintf('The website setting "%s" is deprecated: %s', $context->name, $reason), \E_USER_DEPRECATED);
        }
    }
}
