<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\ValueFormat;

/**
 * An integer stored as text, e.g. "42".
 *
 * Any numeric text is converted (decimals are cut off), but only integers are valid.
 *
 * @implements ValueFormat<int>
 */
final readonly class IntValue implements ValueFormat
{
    #[\Override]
    public function type(): Type
    {
        return Type::Text;
    }

    #[\Override]
    public function convert(mixed $value): int
    {
        if (!is_numeric($value)) {
            throw InvalidValue::because('Expected a numeric value.');
        }

        return (int) $value;
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        return \is_string($value) && Integer::matches($value) ? null : 'Expected an integer.';
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self;
    }
}
