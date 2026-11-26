<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Pimcore;

use Pimcore\Cache\RuntimeCache;
use Pimcore\Config;
use Pimcore\Model\WebsiteSetting;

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
     * Clears the website config (one key per language, sharing a prefix), the per-id cache
     * of `WebsiteSetting::getById()` and the name cache of `getByName()`.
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

        // Pimcore has no API for this cache, which keeps the row a name resolved to (also after a fallback)
        if (property_exists(WebsiteSetting::class, 'nameIdMappingCache')) {
            (new \ReflectionProperty(WebsiteSetting::class, 'nameIdMappingCache'))->setValue(null, []);
        }
    }
}
