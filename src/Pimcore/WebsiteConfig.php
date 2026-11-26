<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Pimcore;

use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * The website settings stored in Pimcore: the cached website config of the current site, or a direct lookup.
 *
 * @internal
 */
interface WebsiteConfig
{
    /**
     * Returns the cached value of the setting, or null if it does not exist.
     */
    public function value(string $name, ?string $language): mixed;

    /**
     * Looks the setting up directly, falling back from the site to all sites and to the fallback language.
     *
     * @return array{type: Type, value: mixed}|null
     *
     * @throws \InvalidArgumentException if the stored type is not supported
     */
    public function stored(string $name, ?int $siteId, ?string $language, ?string $fallbackLanguage): ?array;

    /**
     * Clears the runtime caches, so a read within the same request sees a preceding write.
     */
    public function clearRuntimeCache(): void;
}
