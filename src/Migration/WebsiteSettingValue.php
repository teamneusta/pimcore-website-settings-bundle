<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Migration;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * A website setting to add in a migration. The type is taken from the description of the setting,
 * or else from the value; give it only for an empty value of a setting without description.
 */
final readonly class WebsiteSettingValue implements \Stringable
{
    /**
     * @param mixed $value a bool, a scalar, an element or null
     */
    public function __construct(
        public string|\BackedEnum $name,
        public mixed $value = null,
        public ?string $language = null,
        public ?int $siteId = null,
        public ?Type $type = null,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if the name is invalid
     */
    public function identifier(): Identifier
    {
        return new Identifier($this->name, $this->siteId, $this->language);
    }

    /**
     * @throws \InvalidArgumentException if the type cannot be determined, differs from the described one or does not fit
     *                                   the value, or the value is invalid for the described format
     */
    public function toWebsiteSetting(): WebsiteSetting
    {
        return new WebsiteSetting($this->identifier(), $this->data());
    }

    /**
     * The name with site and language, e.g. `"max_items" (site 3, language "de")`.
     */
    #[\Override]
    public function __toString(): string
    {
        $identifier = $this->identifier();
        $scope = array_filter([
            null !== $identifier->siteId() ? \sprintf('site %d', $identifier->siteId()) : '',
            null !== $identifier->language() && '' !== $identifier->language() ? \sprintf('language "%s"', $identifier->language()) : '',
        ]);

        return \sprintf('"%s"', $identifier->name()) . ([] === $scope ? '' : \sprintf(' (%s)', implode(', ', $scope)));
    }

    private function data(): Data
    {
        $metadata = $this->name instanceof DescribedWebsiteSetting ? $this->name->metadata() : null;

        if (null !== $metadata && null !== $this->type && $this->type !== $metadata->type) {
            throw new \InvalidArgumentException(\sprintf(
                'The type "%s" differs from the type "%s" of the website setting %s.',
                $this->type->value,
                $metadata->type->value,
                $this,
            ));
        }

        $type = $metadata->type ?? $this->type ?? self::typeOf($this->value)
            ?? throw new \InvalidArgumentException(\sprintf('The type of the website setting %s is required, it is neither described nor given by a value.', $this));

        // the default of a described setting, unless a value is given
        $value = $this->value ?? $metadata?->default;
        if (null !== $value && '' !== $value && null !== $reason = $metadata?->format?->validate(\is_scalar($value) ? (string) $value : $value)) {
            throw new \InvalidArgumentException(\sprintf('The value of the website setting %s is invalid: %s', $this, $reason));
        }

        return match (true) {
            Type::Bool === $type && (null === $value || \is_bool($value)) => Data::bool($value),
            Type::Text === $type && (null === $value || \is_scalar($value)) && !\is_bool($value) => Data::text($value),
            Type::Asset === $type && (null === $value || $value instanceof Asset) => Data::asset($value),
            Type::Document === $type && (null === $value || $value instanceof Document) => Data::document($value),
            Type::Object === $type && (null === $value || $value instanceof DataObject) => Data::object($value),
            default => throw new \InvalidArgumentException(\sprintf(
                'A value of type "%s" does not fit the type "%s" of the website setting %s.',
                get_debug_type($value),
                $type->value,
                $this,
            )),
        };
    }

    private static function typeOf(mixed $value): ?Type
    {
        return match (true) {
            \is_bool($value) => Type::Bool,
            \is_scalar($value) => Type::Text,
            $value instanceof Asset => Type::Asset,
            $value instanceof Document => Type::Document,
            $value instanceof DataObject => Type::Object,
            default => null,
        };
    }
}
