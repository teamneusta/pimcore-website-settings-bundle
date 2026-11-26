<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

/**
 * @internal
 */
final class Integer
{
    /**
     * Whether the text is an integer within the range of PHP, surrounding whitespace and leading zeros allowed.
     */
    public static function matches(string $value): bool
    {
        if (1 !== preg_match('/^(-?)0*(\d+)$/', trim($value), $matches)) {
            return false;
        }

        $normalized = ('0' === $matches[2] ? '' : $matches[1]) . $matches[2];

        // an integer beyond the range is cast to the nearest limit
        return (string) (int) $normalized === $normalized;
    }
}
