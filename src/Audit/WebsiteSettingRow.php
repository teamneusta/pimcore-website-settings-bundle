<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\WebsiteSetting as PimcoreWebsiteSetting;

/**
 * A stored website setting.
 *
 * @internal
 */
final readonly class WebsiteSettingRow
{
    /**
     * @param int|null $siteId   null if the row applies to all sites
     * @param string   $language empty if the row applies to all languages
     * @param mixed    $value    a bool, a string, an element, or null if it is empty or the element is gone
     */
    public function __construct(
        public string $name,
        public string $type,
        public ?int $siteId,
        public string $language,
        public mixed $value,
    ) {
    }

    /**
     * Resolves the value like Pimcore's website config does, since the raw value of a bool is e.g. "1".
     */
    public static function fromPimcore(PimcoreWebsiteSetting $setting): self
    {
        $type = (string) $setting->getType();
        $value = $setting->getData();

        return new self(
            $setting->getName(),
            $type,
            $setting->getSiteId() ?: null,
            $setting->getLanguage(),
            match (true) {
                Type::Bool->value === $type => (bool) $value,
                Type::Text->value === $type && \is_scalar($value) => (string) $value,
                default => $value,
            },
        );
    }

    public function isEmpty(): bool
    {
        return null === $this->value || '' === $this->value;
    }

    /**
     * Whether the row applies to the site, either for it or for all sites.
     */
    public function appliesToSite(?int $siteId): bool
    {
        return null === $this->siteId || $this->siteId === $siteId;
    }

    /**
     * Whether the row applies to the language, either for it or for all languages.
     */
    public function appliesToLanguage(string $language): bool
    {
        return '' === $this->language || $this->language === $language;
    }

    /**
     * Where the row applies, e.g. ` (site 3, language "de")`, empty for all sites and languages.
     */
    public function where(): string
    {
        return self::scope($this->siteId, $this->language);
    }

    /**
     * Describes a site and language, e.g. ` (site 3, language "de")`.
     */
    public static function scope(?int $siteId, string $language): string
    {
        $parts = array_filter([
            null !== $siteId ? \sprintf('site %d', $siteId) : '',
            '' !== $language ? \sprintf('language "%s"', $language) : '',
        ]);

        return [] === $parts ? '' : \sprintf(' (%s)', implode(', ', $parts));
    }
}
