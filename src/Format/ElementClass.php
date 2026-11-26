<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Pimcore\Model\Element\ElementInterface;

/**
 * @internal
 */
final class ElementClass
{
    /**
     * @param class-string $expected
     */
    public static function mismatch(string $expected, mixed $value): string
    {
        $actual = $value instanceof ElementInterface
            ? \sprintf('%s (id %s)', $value::class, $value->getId() ?? 'none')
            : get_debug_type($value);

        return \sprintf('Expected an instance of "%s", but got %s.', $expected, $actual);
    }
}
