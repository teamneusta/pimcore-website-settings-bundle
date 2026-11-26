<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle;

/**
 * Resolves a website setting name given as `string|BackedEnum` to a plain string.
 *
 * @internal
 */
final class SettingName
{
    /**
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public static function resolve(string|\BackedEnum $name): string
    {
        if (!$name instanceof \BackedEnum) {
            return $name;
        }

        if (!\is_string($name->value)) {
            throw new \InvalidArgumentException(\sprintf(
                'Website setting names must be strings, but "%s" is backed by int.',
                $name::class,
            ));
        }

        return $name->value;
    }
}
