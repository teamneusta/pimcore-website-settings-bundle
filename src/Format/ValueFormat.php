<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * Interprets the stored value of a website setting, e.g. a text as a list of integers.
 * Gets values of its {@see self::type()} only: a `bool`, a non-empty `string` or the element.
 *
 * @template-covariant T
 */
interface ValueFormat
{
    /**
     * The Pimcore type the value is stored as.
     */
    public function type(): Type;

    /**
     * Converts the stored value, leniently where a meaningful value can still be derived.
     *
     * @return T
     *
     * @throws InvalidValue if the value cannot be converted at all
     */
    public function convert(mixed $value): mixed;

    /**
     * Checks the stored value strictly and returns why it does not match this format, or null if it does.
     */
    public function validate(mixed $value): ?string;

    /**
     * Whether a setting declared with the $declared format may be read with this format.
     *
     * @param ValueFormat<mixed> $declared
     */
    public function accepts(self $declared): bool;
}
