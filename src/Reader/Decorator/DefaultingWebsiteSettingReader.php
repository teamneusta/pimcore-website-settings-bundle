<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\AbstractWebsiteSettingReaderDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;

/**
 * Returns the default of a described setting if no value or an empty text is read, converted by the format given to `get()`.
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
        if (!self::isMissing($value)) {
            return $value;
        }

        $metadata = $context->metadata();
        if (null === $metadata || !$context->receivesDefault($metadata)) {
            return $value;
        }

        try {
            $default = null === $context->format ? $metadata->default : $context->format->convert($metadata->default);
        } catch (InvalidValue $e) {
            throw InvalidValue::forSetting($context->name, $e);
        }

        return $default;
    }

    /**
     * Pimcore stores a text without value as an empty one, so an empty text is missing as well.
     */
    private static function isMissing(mixed $value): bool
    {
        if (null === $value) {
            return true;
        }

        return '' === $value;
    }
}
