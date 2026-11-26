<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Metadata;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidSettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;

/**
 * All website settings of the configured enums, to look up the description of a setting by its name.
 */
final class SettingCatalog
{
    /** @var array<string, DescribedWebsiteSetting>|null */
    private ?array $settings = null;

    /**
     * @internal
     *
     * @param list<string> $enums
     */
    public function __construct(
        private readonly array $enums,
    ) {
    }

    /**
     * @return list<DescribedWebsiteSetting> in the order of the configured enums and their cases
     *
     * @throws InvalidSettingCatalog
     */
    public function all(): array
    {
        return array_values($this->settings());
    }

    /**
     * Returns the described setting with the name, or null if there is none.
     * A case of an enum that is not configured is looked up by its value, like a name,
     * since only the configured enums are validated.
     *
     * @throws InvalidSettingCatalog
     * @throws \InvalidArgumentException if $name is a `BackedEnum` case backed by an int
     */
    public function find(string|\BackedEnum $name): ?DescribedWebsiteSetting
    {
        return $this->settings()[SettingName::resolve($name)] ?? null;
    }

    /**
     * @return array<string, DescribedWebsiteSetting>
     */
    private function settings(): array
    {
        if (null !== $this->settings) {
            return $this->settings;
        }

        $settings = [];
        foreach ($this->enums as $enum) {
            if (!is_subclass_of($enum, DescribedWebsiteSetting::class)) {
                throw InvalidSettingCatalog::notDescribed($enum);
            }

            foreach ($enum::cases() as $case) {
                if (!\is_string($case->value)) {
                    throw InvalidSettingCatalog::notStringBacked($enum);
                }

                if (isset($settings[$case->value])) {
                    throw InvalidSettingCatalog::duplicateName($case->value, $settings[$case->value], $case);
                }

                $settings[$case->value] = $case;
            }
        }

        return $this->settings = $settings;
    }
}
