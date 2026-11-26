<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\ValueFormat;

/**
 * A decimal number stored as text, with a dot as separator, e.g. "19.5".
 *
 * Also reads settings declared as {@see IntValue}.
 *
 * @implements ValueFormat<float>
 */
final readonly class FloatValue implements ValueFormat
{
    #[\Override]
    public function type(): Type
    {
        return Type::Text;
    }

    #[\Override]
    public function convert(mixed $value): float
    {
        if (!is_numeric($value)) {
            throw InvalidValue::because('Expected a numeric value.');
        }

        return (float) $value;
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        return \is_string($value) && is_numeric(trim($value)) ? null : 'Expected a number.';
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self || $declared instanceof IntValue;
    }
}
