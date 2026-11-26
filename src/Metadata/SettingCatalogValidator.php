<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Metadata;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidSettingCatalog;

/**
 * Validates enums of website settings: the enums, the #[Setting] and other attributes of each case, and the environments.
 *
 * @internal
 */
final class SettingCatalogValidator
{
    /**
     * @param list<string> $enums
     * @param list<string> $environments the known environments, empty to allow any
     *
     * @throws InvalidSettingCatalog
     */
    public static function validate(array $enums, array $environments = []): void
    {
        foreach ((new SettingCatalog($enums))->all() as $setting) {
            try {
                $metadata = $setting->metadata();

                // also the attributes of the project, to report their errors early
                foreach ((new \ReflectionEnumBackedCase($setting::class, $setting->name))->getAttributes() as $attribute) {
                    $attribute->newInstance();
                }
            } catch (\Throwable $e) {
                throw InvalidSettingCatalog::invalidMetadata($setting, $e);
            }

            if ([] !== $environments && [] !== $unknown = array_values(array_diff($metadata->environments, $environments))) {
                throw InvalidSettingCatalog::unknownEnvironments($setting, $unknown, $environments);
            }
        }
    }
}
