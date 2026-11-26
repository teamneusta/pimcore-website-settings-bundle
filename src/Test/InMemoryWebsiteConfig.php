<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Test;

use Neusta\Pimcore\WebsiteSettingsBundle\Pimcore\WebsiteConfig;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * Website settings in memory, resolved like Pimcore does: from the site to all sites, from the language to all languages.
 *
 * @internal
 */
final class InMemoryWebsiteConfig implements WebsiteConfig
{
    /** @var array<string, array<string, bool|string|Asset|Document|DataObject|null>> values by name and "site|language" */
    private array $values = [];

    public function set(string $name, ?int $siteId, string $language, bool|string|Asset|Document|DataObject|null $value): void
    {
        $this->values[$name][($siteId ?? '') . '|' . $language] = $value;
    }

    #[\Override]
    public function value(string $name, ?string $language): mixed
    {
        // the cached website config of a request without site
        return $this->find($name, null, $language)['value'] ?? null;
    }

    #[\Override]
    public function stored(string $name, ?int $siteId, ?string $language, ?string $fallbackLanguage): ?array
    {
        return $this->find($name, $siteId, $language)
            ?? ($fallbackLanguage !== $language ? $this->find($name, $siteId, $fallbackLanguage) : null);
    }

    #[\Override]
    public function clearRuntimeCache(): void
    {
    }

    /**
     * @return array{type: Type, value: mixed}|null
     */
    private function find(string $name, ?int $siteId, ?string $language): ?array
    {
        $language ??= '';
        $sites = null === $siteId ? [''] : [$siteId, ''];

        foreach ($sites as $site) {
            foreach (array_unique([$language, '']) as $candidate) {
                if (\array_key_exists($key = $site . '|' . $candidate, $this->values[$name] ?? [])) {
                    $value = $this->values[$name][$key];

                    return null === ($type = self::typeOf($value)) ? null : ['type' => $type, 'value' => $value];
                }
            }
        }

        return null;
    }

    private static function typeOf(mixed $value): ?Type
    {
        return match (true) {
            \is_bool($value) => Type::Bool,
            \is_string($value) => Type::Text,
            $value instanceof Asset => Type::Asset,
            $value instanceof Document => Type::Document,
            $value instanceof DataObject => Type::Object,
            default => null,
        };
    }
}
