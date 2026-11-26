<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Exception;

/**
 * The stored value of a website setting cannot be read in the requested format.
 */
final class InvalidValue extends \UnexpectedValueException implements WebsiteSettingException
{
    private function __construct(string $message, private readonly string $reason, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Thrown by a {@see \Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat}, which does not know the setting name.
     */
    public static function because(string $reason): self
    {
        return new self($reason, $reason);
    }

    public static function forSetting(string $name, self $previous): self
    {
        return new self(
            \sprintf('Invalid value of the website setting with the name "%s": %s', $name, $previous->reason),
            $previous->reason,
            $previous,
        );
    }

    /**
     * Why the value is invalid, without the setting name.
     */
    public function reason(): string
    {
        return $this->reason;
    }
}
