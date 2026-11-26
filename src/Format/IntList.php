<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\ValueFormat;

/**
 * A list of integers stored as separated text, e.g. "1, 2, 3".
 *
 * Non-numeric parts are dropped when converting, but make the value invalid.
 *
 * @implements ValueFormat<list<int>>
 */
final readonly class IntList implements ValueFormat
{
    /** @var non-empty-string */
    private string $separator;

    /**
     * @throws \InvalidArgumentException if $separator is empty
     */
    public function __construct(string $separator = ',')
    {
        if ('' === $separator) {
            throw new \InvalidArgumentException('The separator must not be empty.');
        }

        $this->separator = $separator;
    }

    #[\Override]
    public function type(): Type
    {
        return Type::Text;
    }

    /**
     * @return list<int>
     */
    #[\Override]
    public function convert(mixed $value): array
    {
        if (!\is_string($value)) {
            throw InvalidValue::because('Expected a text.');
        }

        return array_map(intval(...), array_values(array_filter(explode($this->separator, $value), is_numeric(...))));
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        if (!\is_string($value)) {
            return 'Expected a text.';
        }

        foreach (explode($this->separator, $value) as $part) {
            if ('' !== trim($part) && !Integer::matches($part)) {
                return \sprintf('Expected a list of integers separated by "%s", but "%s" is not an integer.', $this->separator, trim($part));
            }
        }

        return null;
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self && $declared->separator === $this->separator;
    }
}
