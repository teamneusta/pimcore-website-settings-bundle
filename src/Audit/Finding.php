<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

/**
 * A problem of a stored website setting, found by the {@see WebsiteSettingAuditor}.
 *
 * @internal
 */
final readonly class Finding
{
    /**
     * @param string $setting the name of the website setting
     */
    public function __construct(
        public Severity $severity,
        public string $setting,
        public string $message,
    ) {
    }

    public static function error(string $setting, string $message): self
    {
        return new self(Severity::Error, $setting, $message);
    }

    public static function warning(string $setting, string $message): self
    {
        return new self(Severity::Warning, $setting, $message);
    }

    public function isError(): bool
    {
        return Severity::Error === $this->severity;
    }
}
