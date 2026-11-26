<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Documentation;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\Finding;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\StoredSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\LocalizedText;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Builds the documentation of the website settings for the Pimcore backend: what every setting is and expects,
 * where it is stored and what the audit found, translated into the language of the admin user.
 *
 * @internal
 *
 * @phpstan-type Entry array{
 *     name: string,
 *     described: bool,
 *     group: string,
 *     groupOrder: int,
 *     type: string,
 *     format: string,
 *     localized: bool,
 *     siteSpecific: bool,
 *     required: bool,
 *     default: string,
 *     deprecated: string,
 *     environments: list<string>,
 *     languages: list<string>,
 *     sites: list<int>,
 *     description: string,
 *     status: 'ok'|'warning'|'error',
 *     findings: list<string>,
 * }
 */
final readonly class WebsiteSettingDocs
{
    public function __construct(
        private SettingCatalog $catalog,
        private WebsiteSettingAuditor $auditor,
        private StoredSettings $storedSettings,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<Entry> sorted by group and name
     */
    public function build(string $locale): array
    {
        $findingsByName = [];
        foreach ($this->auditor->audit() as $finding) {
            $findingsByName[$finding->setting][] = $finding;
        }

        $languagesByName = $sitesByName = [];
        foreach ($this->storedSettings->rows() as $row) {
            $languagesByName[$row->name] ??= [];
            $sitesByName[$row->name] ??= [];

            if ('' !== $row->language) {
                $languagesByName[$row->name][] = $row->language;
            }

            if (null !== $row->siteId) {
                $sitesByName[$row->name][] = $row->siteId;
            }
        }

        $groupOrder = $this->groupOrder();

        $entries = [];
        foreach ($this->catalog->all() as $setting) {
            $name = SettingName::resolve($setting);
            $metadata = $setting->metadata();
            [$description, $untranslated] = $this->description($metadata, $locale);

            $entries[] = [
                'name' => $name,
                'described' => true,
                'group' => null === $metadata->group ? '' : $this->groupLabel($metadata->group, $locale),
                'groupOrder' => null === $metadata->group ? \count($groupOrder) : $groupOrder[self::groupKey($metadata->group)] ?? \count($groupOrder),
                'type' => $metadata->type->value,
                'format' => FormatLabel::of($metadata->format),
                'localized' => $metadata->localized,
                'siteSpecific' => $metadata->siteSpecific,
                'required' => $metadata->required,
                'default' => match ($metadata->default) {
                    null => '',
                    true => 'true',
                    false => 'false',
                    default => $metadata->default,
                },
                'deprecated' => $metadata->deprecated ?? '',
                'environments' => $metadata->environments,
                'languages' => self::sorted($languagesByName[$name] ?? []),
                'sites' => self::sorted($sitesByName[$name] ?? []),
                'description' => $description,
                ...self::status([
                    ...($findingsByName[$name] ?? []),
                    ...($untranslated ? [Finding::warning($name, \sprintf('The description has no text in the language "%s".', $locale))] : []),
                ]),
            ];
            unset($languagesByName[$name]);
        }

        // stored settings without description
        foreach ($languagesByName as $name => $languages) {
            $name = (string) $name;
            $entries[] = [
                'name' => $name,
                'described' => false,
                'group' => '',
                'groupOrder' => \count($groupOrder) + 1,
                'type' => '',
                'format' => '',
                'localized' => false,
                'siteSpecific' => false,
                'required' => false,
                'default' => '',
                'deprecated' => '',
                'environments' => [],
                'languages' => self::sorted($languages),
                'sites' => self::sorted($sitesByName[$name] ?? []),
                'description' => '',
                ...self::status($findingsByName[$name] ?? []),
            ];
        }

        usort($entries, static fn (array $a, array $b): int => [$a['groupOrder'], $a['name']] <=> [$b['groupOrder'], $b['name']]);

        return $entries;
    }

    /**
     * @return array{string, bool} the description, and whether a translation is missing
     */
    private function description(Setting $metadata, string $locale): array
    {
        if (!$metadata->description instanceof TranslatableInterface) {
            return [$metadata->description, false];
        }

        $description = $metadata->description;
        $text = $description->trans($this->translator, $locale);

        $untranslated = match (true) {
            $description instanceof LocalizedText => !$description->covers($locale),
            // a translator returns the (trimmed) message id of a missing translation, e.g. of a TranslatableMessage
            method_exists($description, 'getMessage') => \is_string($message = $description->getMessage()) && $text === trim($message),
            default => false,
        };

        return [$text, $untranslated];
    }

    private function groupLabel(\UnitEnum $group, string $locale): string
    {
        return match (true) {
            $group instanceof TranslatableInterface => $group->trans($this->translator, $locale),
            $group instanceof \BackedEnum => (string) $group->value,
            default => $group->name,
        };
    }

    /**
     * Orders the groups by their enums, in the order the settings use them first, and the cases of each enum.
     *
     * @return array<string, int>
     */
    private function groupOrder(): array
    {
        $enums = [];
        foreach ($this->catalog->all() as $setting) {
            if (null !== $group = $setting->metadata()->group) {
                $enums[$group::class] = $group::cases();
            }
        }

        $order = [];
        foreach ($enums as $cases) {
            foreach ($cases as $case) {
                $order[self::groupKey($case)] = \count($order);
            }
        }

        return $order;
    }

    private static function groupKey(\UnitEnum $group): string
    {
        return $group::class . '::' . $group->name;
    }

    /**
     * @param list<Finding> $findings
     *
     * @return array{status: 'ok'|'warning'|'error', findings: list<string>}
     */
    private static function status(array $findings): array
    {
        return [
            'status' => match (true) {
                [] !== array_filter($findings, static fn (Finding $finding): bool => $finding->isError()) => 'error',
                [] !== $findings => 'warning',
                default => 'ok',
            },
            'findings' => array_map(static fn (Finding $finding): string => $finding->message, $findings),
        ];
    }

    /**
     * @template T of int|string
     *
     * @param list<T> $values
     *
     * @return list<T>
     */
    private static function sorted(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }
}
