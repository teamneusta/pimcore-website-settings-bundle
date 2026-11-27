<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;

/**
 * Loads the described settings and formats at analysis time, from the classes of the project.
 *
 * @internal
 */
final class DescribedSettings
{
    private ?SettingCatalog $catalog = null;

    /** @var array<string, ReadsWebsiteSetting|null> by the classes and the method */
    private array $readers = [];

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

        return $this->configured($name);
    }

    /**
     * The setting the bundle finds for a name or enum case, null if it is not among the configured enums.
     * Like at runtime, a case of an enum that is not configured is looked up by its value.
     */
    public function configured(string|\BackedEnum $name): ?DescribedWebsiteSetting
    {
        try {
            return $this->catalog()->find($name);
        } catch (\Throwable) {
            // reported when the container is built
            return null;
        }
    }

    /**
     * The description of a setting, null if it is invalid.
     */
    public function metadata(DescribedWebsiteSetting $setting): ?Setting
    {
        try {
            return $setting->metadata();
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

    /**
     * The #[ReadsWebsiteSetting] of a method of one of the classes, also declared on a parent or an interface;
     * null if there is none (or it is invalid).
     *
     * @param list<string> $classes
     */
    public function readsWebsiteSetting(array $classes, string $method): ?ReadsWebsiteSetting
    {
        // asked for every method call, also by the type of the reads
        $key = implode('|', $classes) . '::' . $method;
        if (!\array_key_exists($key, $this->readers)) {
            $this->readers[$key] = $this->findReadsWebsiteSetting($classes, $method);
        }

        return $this->readers[$key];
    }

    /**
     * @param list<string> $classes
     */
    private function findReadsWebsiteSetting(array $classes, string $method): ?ReadsWebsiteSetting
    {
        foreach ($classes as $class) {
            foreach (self::withAncestors($class) as $candidate) {
                if (!method_exists($candidate, $method)) {
                    continue;
                }

                try {
                    $attribute = $this->declaredReadsWebsiteSetting($candidate, $method);
                } catch (\Throwable) {
                    return null;
                }

                if (null !== $attribute) {
                    return $attribute;
                }
            }
        }

        return null;
    }

    /**
     * The #[ReadsWebsiteSetting] declared on exactly this method, null if there is none.
     *
     * @throws \InvalidArgumentException if the attribute is invalid
     * @throws \ReflectionException      if the method does not exist
     */
    public function declaredReadsWebsiteSetting(string $class, string $method): ?ReadsWebsiteSetting
    {
        $attributes = (new \ReflectionMethod($class, $method))->getAttributes(ReadsWebsiteSetting::class);

        if ([] === $attributes) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    /**
     * @return list<string> the class, its parents and its interfaces
     */
    private static function withAncestors(string $class): array
    {
        try {
            return [$class, ...array_values(class_parents($class) ?: []), ...array_values(class_implements($class) ?: [])];
        } catch (\Throwable) {
            return [];
        }
    }

    private function catalog(): SettingCatalog
    {
        return $this->catalog ??= new SettingCatalog($this->enums);
    }
}
