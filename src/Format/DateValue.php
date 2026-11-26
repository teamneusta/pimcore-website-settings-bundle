<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\ValueFormat;

/**
 * A date stored as text in a `DateTimeImmutable::createFromFormat()` format, e.g. "d.m.Y".
 * Missing fields are reset (00:00:00); overflowing dates like "31.02.2026" convert, but are invalid.
 *
 * @implements ValueFormat<\DateTimeImmutable>
 */
final readonly class DateValue implements ValueFormat
{
    public function __construct(
        private string $format = 'Y-m-d',
    ) {
    }

    #[\Override]
    public function type(): Type
    {
        return Type::Text;
    }

    #[\Override]
    public function convert(mixed $value): \DateTimeImmutable
    {
        if (!\is_string($value) || !$date = $this->parse($value)) {
            throw InvalidValue::because(\sprintf('Expected a date in the format "%s".', $this->format));
        }

        return $date;
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        if (\is_string($value) && ($date = $this->parse($value)) && $date->format($this->format) === trim($value)) {
            return null;
        }

        return \sprintf('Expected a date in the format "%s".', $this->format);
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self && $declared->format === $this->format;
    }

    private function parse(string $value): ?\DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('!' . $this->format, trim($value)) ?: null;
    }
}
