<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Documentation;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;

/**
 * A best-effort label of a format for editors, e.g. `ObjectOf(Folder)` or `DateValue("d.m.Y")`.
 *
 * @internal
 */
final class FormatLabel
{
    /**
     * @param ValueFormat<mixed>|null $format
     */
    public static function of(?ValueFormat $format): string
    {
        if (null === $format) {
            return '';
        }

        $arguments = [];
        foreach ((new \ReflectionObject($format))->getProperties() as $property) {
            if (!$property->isStatic() && null !== $argument = self::argument($property->getValue($format))) {
                $arguments[] = $argument;
            }
        }

        return (new \ReflectionClass($format))->getShortName() . ([] === $arguments ? '' : '(' . implode(', ', $arguments) . ')');
    }

    private static function argument(mixed $value): ?string
    {
        return match (true) {
            \is_string($value) && str_contains($value, '\\') && class_exists($value) => (new \ReflectionClass($value))->getShortName(),
            \is_string($value) => '"' . $value . '"',
            \is_bool($value) => $value ? 'true' : 'false',
            \is_int($value), \is_float($value) => (string) $value,
            default => null,
        };
    }
}
