<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;

/**
 * Loads the described settings and formats at analysis time, from the classes of the project.
 *
 * @internal
 */
final class DescribedSettings
{
    private ?SettingCatalog $catalog = null;

    /**
     * @param list<string> $enums the enums to find a setting by its name in, as configured in the bundle
     */
    public function __construct(
        private readonly array $enums,
    ) {
    }

    /**
     * The enum case of the given class and name, null if there is none.
     */
    public function enumCase(string $class, string $case): ?\UnitEnum
    {
        try {
            $value = \constant($class . '::' . $case);
        } catch (\Throwable) {
            return null;
        }

        return $value instanceof \UnitEnum ? $value : null;
    }

    /**
     * The described setting of a name or enum case, null if it is not described (or its enum is invalid).
     */
    public function find(string|\BackedEnum $name): ?DescribedWebsiteSetting
    {
        if ($name instanceof DescribedWebsiteSetting) {
            return $name;
        }

        try {
            return $this->catalog()->find($name);
        } catch (\Throwable) {
            // reported when the container is built
            return null;
        }
    }

    /**
     * Creates a format from the arguments of its constructor, null if that fails.
     *
     * @param array<int|string, mixed> $arguments
     *
     * @return ValueFormat<mixed>|null
     */
    public function format(string $class, array $arguments): ?ValueFormat
    {
        if (!is_subclass_of($class, ValueFormat::class)) {
            return null;
        }

        try {
            return new $class(...$arguments);
        } catch (\Throwable) {
            return null;
        }
    }

    private function catalog(): SettingCatalog
    {
        return $this->catalog ??= new SettingCatalog($this->enums);
    }
}
