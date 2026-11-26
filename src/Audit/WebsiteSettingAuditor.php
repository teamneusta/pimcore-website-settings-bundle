<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * Compares the stored website settings with their descriptions in the {@see SettingCatalog}.
 */
final readonly class WebsiteSettingAuditor
{
    /**
     * @internal
     *
     * @param string $environment the kernel environment the settings are audited for
     */
    public function __construct(
        private SettingCatalog $catalog,
        private StoredSettings $storedSettings,
        private string $environment,
    ) {
    }

    /**
     * @return list<Finding> in the order of the catalog, followed by the stored settings without description
     */
    public function audit(): array
    {
        $rowsByName = [];
        foreach ($this->storedSettings->rows() as $row) {
            $rowsByName[$row->name][] = $row;
        }

        $languages = $this->storedSettings->languages();

        $findings = [];
        foreach ($this->catalog->all() as $setting) {
            $name = SettingName::resolve($setting);
            array_push($findings, ...$this->auditSetting($name, $setting->metadata(), $rowsByName[$name] ?? [], $languages));
            unset($rowsByName[$name]);
        }

        foreach (array_keys($rowsByName) as $name) {
            $findings[] = Finding::warning((string) $name, 'Is stored, but not described.');
        }

        return $findings;
    }

    /**
     * @param list<WebsiteSettingRow> $rows
     * @param list<string>            $languages
     *
     * @return list<Finding>
     */
    private function auditSetting(string $name, Setting $metadata, array $rows, array $languages): array
    {
        if ([] === $rows) {
            return [match (true) {
                $metadata->required => Finding::error($name, 'Is required, but not stored.'),
                null !== $metadata->default => Finding::warning($name, \sprintf('Is not stored, the default %s applies.', self::export($metadata->default))),
                default => Finding::warning($name, 'Is not stored, the fallback applies.'),
            }];
        }

        $findings = null === $metadata->deprecated ? [] : [Finding::warning($name, \sprintf('Is deprecated, but still stored: %s', $metadata->deprecated))];
        foreach ($rows as $row) {
            if ($finding = $this->auditRow($name, $metadata, $row)) {
                $findings[] = $finding;
            }
        }

        array_push($findings, ...self::auditSites($name, $metadata, $rows));
        array_push($findings, ...self::auditLanguages($name, $metadata, $rows, $languages));

        return $findings;
    }

    private static function export(bool|string $value): string
    {
        return \is_bool($value) ? ($value ? 'true' : 'false') : \sprintf('"%s"', $value);
    }

    private function auditRow(string $name, Setting $metadata, WebsiteSettingRow $row): ?Finding
    {
        if ($row->type !== $metadata->type->value) {
            return Finding::error($name, \sprintf('Is stored as type "%s"%s, but "%s" is expected.', $row->type, $row->where(), $metadata->type->value));
        }

        if ($this->isActiveOutsideOfItsEnvironments($metadata, $row)) {
            return Finding::error($name, \sprintf(
                'Is active%s, but only allowed in the environments "%s" (this is "%s").',
                $row->where(),
                implode('", "', $metadata->environments),
                $this->environment,
            ));
        }

        if (Type::Bool === $metadata->type) {
            return null;
        }

        if ($row->isEmpty()) {
            $message = Type::Text === $metadata->type
                ? \sprintf('Has an empty value%s.', $row->where())
                : \sprintf('References no element%s, it is empty or was deleted.', $row->where());

            return $metadata->required ? Finding::error($name, $message) : Finding::warning($name, $message);
        }

        if (null !== $reason = $metadata->format?->validate($row->value)) {
            return Finding::error($name, \sprintf('Has an invalid value%s: %s', $row->where(), $reason));
        }

        return null;
    }

    /**
     * @param list<WebsiteSettingRow> $rows
     *
     * @return list<Finding>
     */
    private static function auditSites(string $name, Setting $metadata, array $rows): array
    {
        $sites = self::sites($rows);

        if (!$metadata->siteSpecific) {
            return [] === $sites ? [] : [Finding::warning($name, \sprintf(
                'Has values for the sites %s, but is not marked as site-specific.',
                implode(', ', $sites),
            ))];
        }

        if ([] !== $sites && !self::hasGlobalRow($rows)) {
            return [Finding::warning($name, 'Has no value for all sites, so sites without an own value get none.')];
        }

        return [];
    }

    /**
     * Checks that every language is covered on each site, the way Pimcore falls back to rows for all sites and languages.
     *
     * @param list<WebsiteSettingRow> $rows
     * @param list<string>            $languages
     *
     * @return list<Finding>
     */
    private static function auditLanguages(string $name, Setting $metadata, array $rows, array $languages): array
    {
        $storedLanguages = array_values(array_unique(array_filter(array_map(static fn (WebsiteSettingRow $row): string => $row->language, $rows))));

        if (!$metadata->localized) {
            return [] === $storedLanguages ? [] : [Finding::warning($name, \sprintf(
                'Has values for the languages "%s", but is not marked as localized.',
                implode('", "', $storedLanguages),
            ))];
        }

        // sites without a global row are reported by auditSites()
        $sites = [...(self::hasGlobalRow($rows) ? [null] : []), ...self::sites($rows)];

        $findings = [];
        foreach ($sites as $site) {
            foreach ($languages as $language) {
                $covered = array_filter($rows, static fn (WebsiteSettingRow $row): bool => $row->appliesToSite($site) && $row->appliesToLanguage($language));

                if ([] === $covered) {
                    $findings[] = Finding::warning($name, \sprintf('Has no value%s, it is empty there.', WebsiteSettingRow::scope($site, $language)));
                }
            }
        }

        return $findings;
    }

    private function isActiveOutsideOfItsEnvironments(Setting $metadata, WebsiteSettingRow $row): bool
    {
        if ([] === $metadata->environments || \in_array($this->environment, $metadata->environments, true)) {
            return false;
        }

        return Type::Bool === $metadata->type ? true === $row->value : !$row->isEmpty();
    }

    /**
     * @param list<WebsiteSettingRow> $rows
     *
     * @return list<int> the sites with an own row
     */
    private static function sites(array $rows): array
    {
        $sites = array_values(array_unique(array_filter(array_map(static fn (WebsiteSettingRow $row): ?int => $row->siteId, $rows), static fn (?int $site): bool => null !== $site)));
        sort($sites);

        return $sites;
    }

    /**
     * @param list<WebsiteSettingRow> $rows
     */
    private static function hasGlobalRow(array $rows): bool
    {
        return [] !== array_filter($rows, static fn (WebsiteSettingRow $row): bool => null === $row->siteId);
    }
}
