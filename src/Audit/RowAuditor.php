<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * Checks a stored row against the description of its setting, for the audit and when a setting is saved.
 *
 * @internal
 */
final readonly class RowAuditor
{
    /**
     * @param string $environment the kernel environment the rows are checked for
     */
    public function __construct(
        private string $environment,
    ) {
    }

    public function audit(string $name, Setting $metadata, WebsiteSettingRow $row): ?Finding
    {
        if (null !== $finding = $this->validate($name, $metadata, $row)) {
            return $finding;
        }

        if (Type::Bool !== $metadata->type && $row->isEmpty()) {
            $message = Type::Text === $metadata->type
                ? \sprintf('Has an empty value%s.', $row->where())
                : \sprintf('References no element%s, it is empty or was deleted.', $row->where());

            return $metadata->required ? Finding::error($name, $message) : Finding::warning($name, $message);
        }

        return null;
    }

    /**
     * Finds an error that makes the row invalid; an empty value is incomplete at most, but not invalid.
     */
    public function validate(string $name, Setting $metadata, WebsiteSettingRow $row): ?Finding
    {
        if ($row->type !== $metadata->type->value) {
            return Finding::error($name, \sprintf('Has the type "%s"%s, but "%s" is expected.', $row->type, $row->where(), $metadata->type->value));
        }

        // templates read a setting that is not localized without language, so they would not find the row
        if (!$metadata->localized && '' !== $row->language) {
            return Finding::error($name, \sprintf('Has a value%s, but is not marked as localized, so templates do not read it.', $row->where()));
        }

        if ($this->isActiveOutsideOfItsEnvironments($metadata, $row)) {
            return Finding::error($name, \sprintf(
                'Is active%s, but only allowed in the environments "%s" (this is "%s").',
                $row->where(),
                implode('", "', $metadata->environments),
                $this->environment,
            ));
        }

        if (Type::Bool === $metadata->type || $row->isEmpty()) {
            return null;
        }

        if (null !== $reason = $metadata->format?->validate($row->value)) {
            return Finding::error($name, \sprintf('Has an invalid value%s: %s', $row->where(), $reason));
        }

        return null;
    }

    private function isActiveOutsideOfItsEnvironments(Setting $metadata, WebsiteSettingRow $row): bool
    {
        if ([] === $metadata->environments || \in_array($this->environment, $metadata->environments, true)) {
            return false;
        }

        return Type::Bool === $metadata->type ? true === $row->value : !$row->isEmpty();
    }
}
