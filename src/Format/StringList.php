<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\ValueFormat;

/**
 * A list of strings stored as separated text, e.g. "foo, bar"; parts are trimmed, empty parts dropped.
 *
 * Also reads settings declared as {@see IntList} with the same separator.
 *
 * @implements ValueFormat<list<string>>
 */
final readonly class StringList implements ValueFormat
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
     * @return list<string>
     */
    #[\Override]
    public function convert(mixed $value): array
    {
        if (!\is_string($value)) {
            throw InvalidValue::because('Expected a text.');
        }

        return array_values(array_filter(
            array_map(trim(...), explode($this->separator, $value)),
            static fn (string $part): bool => '' !== $part,
        ));
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        return \is_string($value) ? null : 'Expected a text.';
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return match (true) {
            $declared instanceof self => $declared->separator === $this->separator,
            $declared instanceof IntList => (new IntList($this->separator))->accepts($declared),
            default => false,
        };
    }
}
