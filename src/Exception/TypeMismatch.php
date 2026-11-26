<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Exception;

use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * The website setting is stored with another type than the one it is read as.
 */
final class TypeMismatch extends \RuntimeException implements WebsiteSettingException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forType(string $name, Type $expectedType, Type $actualType): self
    {
        return new self(\sprintf(
            'Expected the type of the website setting with the name "%s" to be "%s" but got "%s".',
            $name,
            $expectedType->value,
            $actualType->value,
        ));
    }
}
