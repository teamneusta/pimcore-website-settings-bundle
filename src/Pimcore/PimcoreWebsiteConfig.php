<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Pimcore;

use Pimcore\Cache\RuntimeCache;
use Pimcore\Config;

/**
 * @internal
 */
final class PimcoreWebsiteConfig implements WebsiteConfig
{
    #[\Override]
    public function value(string $name, ?string $language): mixed
    {
        return Config::getWebsiteConfigValue($name, null, $language);
    }

    /**
     * Clears the website config (one key per language, sharing a prefix) and
     * the per-id cache of `WebsiteSetting::getById()`, used by `getByName()`.
     */
    #[\Override]
    public function clearRuntimeCache(): void
    {
        $configPrefix = Config::getWebsiteConfigRuntimeCacheKey(); // @phpstan-ignore staticMethod.internal (Pimcore has no public API to clear it)
        $runtimeCache = RuntimeCache::getInstance();

        // collect first, since unsetting while iterating an ArrayObject is unsafe
        $keysToRemove = [];
        foreach ($runtimeCache as $key => $value) {
            if (\is_string($key) && (str_starts_with($key, $configPrefix) || str_starts_with($key, 'website_setting_'))) {
                $keysToRemove[] = $key;
            }
        }

        foreach ($keysToRemove as $key) {
            $runtimeCache->offsetUnset($key);
        }
    }
}
