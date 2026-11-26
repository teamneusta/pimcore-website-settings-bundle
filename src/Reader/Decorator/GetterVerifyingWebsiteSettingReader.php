<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\GetterMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\AbstractWebsiteSettingReaderDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;

/**
 * Fails if a described setting is read with a getter or format that does not fit its declaration,
 * even if the setting does not exist. A format reads a setting only if it accepts the declared format.
 *
 * @internal
 */
final class GetterVerifyingWebsiteSettingReader extends AbstractWebsiteSettingReaderDecorator
{
    #[\Override]
    protected function beforeRead(ReadContext $context): void
    {
        if (!$declared = $context->metadata()) {
            return;
        }

        $fits = $declared->type === $context->type && (null === $context->format || (null !== $declared->format && $context->format->accepts($declared->format)));

        if (!$fits) {
            throw GetterMismatch::forRead($context, $declared);
        }
    }
}
