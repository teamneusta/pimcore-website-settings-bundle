<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Exception;

/**
 * A website setting is read in a way that needs its description, but it has none.
 */
final class UndescribedSetting extends \LogicException implements WebsiteSettingException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forTwig(string $name): self
    {
        return new self(\sprintf(
            'The website setting "%s" is not described, read it with bool(), string(), asset(), document() or object().',
            $name,
        ));
    }
}
