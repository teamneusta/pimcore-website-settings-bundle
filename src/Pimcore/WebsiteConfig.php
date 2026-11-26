<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Pimcore;

/**
 * Pimcore's cached website config of the current site.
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
     * Clears the runtime caches, so a read within the same request sees a preceding write.
     */
    public function clearRuntimeCache(): void;
}
