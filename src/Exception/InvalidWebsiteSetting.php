<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Exception;

use Pimcore\Model\Element\ValidationException;

/**
 * A website setting is not saved because it does not fit its description.
 *
 * A {@see ValidationException}, so the Pimcore backend shows its message to the editor.
 */
final class InvalidWebsiteSetting extends ValidationException implements WebsiteSettingException
{
    private function __construct(string $message, private readonly string $reason)
    {
        parent::__construct($message);
    }

    /**
     * @param string $reason why the setting is invalid, e.g. `Has an invalid value: Expected an integer.`
     */
    public static function cannotBeSaved(string $name, string $reason): self
    {
        return new self(\sprintf('The website setting "%s" cannot be saved: %s', $name, lcfirst($reason)), $reason);
    }

    /**
     * Why the setting is invalid, without its name.
     */
    public function reason(): string
    {
        return $this->reason;
    }
}
