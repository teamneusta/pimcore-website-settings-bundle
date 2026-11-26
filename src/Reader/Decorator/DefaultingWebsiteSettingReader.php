<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\AbstractWebsiteSettingReaderDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;

/**
 * Returns the default of a described setting if no value is read, converted by the format given to `get()`.
 *
 * @internal
 */
final class DefaultingWebsiteSettingReader extends AbstractWebsiteSettingReaderDecorator
{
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
        $metadata = $context->metadata();

        // a getter of another type cannot return the default
        if (null !== $value || null === $metadata?->default || $metadata->type !== $context->type) {
            return $value;
        }

        try {
            $default = null === $context->format ? $metadata->default : $context->format->convert($metadata->default);
        } catch (InvalidValue $e) {
            throw InvalidValue::forSetting($context->name, $e);
        }

        return $default;
    }
}
