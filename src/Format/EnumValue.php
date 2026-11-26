<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * A case of a backed enum, stored as its value, e.g. "grid" for `ListLayout::Grid`.
 *
 * @template T of \BackedEnum
 *
 * @implements ValueFormat<T>
 */
final readonly class EnumValue implements ValueFormat
{
    /**
     * @param class-string<T> $enum
     */
    public function __construct(
        private string $enum,
    ) {
    }

    #[\Override]
    public function type(): Type
    {
        return Type::Text;
    }

    /**
     * @return T
     */
    #[\Override]
    public function convert(mixed $value): \BackedEnum
    {
        return $this->find($value) ?? throw InvalidValue::because($this->expectation());
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        return null === $this->find($value) ? $this->expectation() : null;
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self && $declared->enum === $this->enum;
    }

    /**
     * @return T|null
     */
    private function find(mixed $value): ?\BackedEnum
    {
        if (!\is_string($value)) {
            return null;
        }

        $value = trim($value);
        $backedByInt = \is_int(($this->enum::cases()[0] ?? null)?->value);

        if ($backedByInt) {
            return Integer::matches($value) ? $this->enum::tryFrom((int) $value) : null;
        }

        return $this->enum::tryFrom($value);
    }

    private function expectation(): string
    {
        return \sprintf(
            'Expected one of "%s".',
            implode('", "', array_map(static fn (\BackedEnum $case): string => (string) $case->value, $this->enum::cases())),
        );
    }
}
