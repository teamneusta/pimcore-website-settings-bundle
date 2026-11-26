<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures;

use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\WebsiteConfig;

final class InMemoryWebsiteConfig implements WebsiteConfig
{
    /**
     * @param array<string, mixed> $values keyed by name, or "name@language"
     */
    public function __construct(
        private array $values = [],
    ) {
    }

    #[\Override]
    public function value(string $name, ?string $language): mixed
    {
        return $this->values[null === $language ? $name : "{$name}@{$language}"] ?? null;
    }

    #[\Override]
    public function stored(string $name, ?int $siteId, ?string $language, ?string $fallbackLanguage): ?array
    {
        return null;
    }

    #[\Override]
    public function clearRuntimeCache(): void
    {
    }
}
