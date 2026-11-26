<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * An email address, e.g. "shop@example.com". Any text is converted (trimmed), but only email addresses are valid.
 *
 * @implements ValueFormat<string>
 */
final readonly class EmailValue implements ValueFormat
{
    #[\Override]
    public function type(): Type
    {
        return Type::Text;
    }

    #[\Override]
    public function convert(mixed $value): string
    {
        if (!\is_string($value)) {
            throw InvalidValue::because('Expected a text.');
        }

        return trim($value);
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        return \is_string($value) && false !== filter_var(trim($value), \FILTER_VALIDATE_EMAIL) ? null : 'Expected an email address.';
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self;
    }
}
