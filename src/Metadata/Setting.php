<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Metadata;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * Describes a case of a {@see DescribedWebsiteSetting} enum for the reader, the audit and the backend documentation.
 */
#[\Attribute(\Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Setting
{
    /**
     * The Pimcore type the setting is stored as.
     */
    public Type $type;

    /**
     * @param string|TranslatableInterface $description  for editors, who cannot see the code; also state the fallback if the setting is missing
     * @param Type|null                    $type         the stored type, taken from $format if omitted
     * @param ValueFormat<mixed>|null      $format       how the stored value is read; without, as its raw Pimcore type
     * @param \UnitEnum|null               $group        topic of the setting, to group the backend documentation
     * @param bool                         $localized    one value per language is expected
     * @param bool                         $siteSpecific values per site are expected
     * @param bool                         $required     a missing or empty value is an error, there is no fallback
     * @param list<string>                 $environments the kernel environments the setting may be active in, empty for all
     *
     * @throws \InvalidArgumentException if the description is empty, or neither type nor format is given, or they differ
     */
    public function __construct(
        public string|TranslatableInterface $description,
        ?Type $type = null,
        public ?ValueFormat $format = null,
        public ?\UnitEnum $group = null,
        public bool $localized = false,
        public bool $siteSpecific = false,
        public bool $required = false,
        public array $environments = [],
    ) {
        if (\is_string($description) && '' === trim($description)) {
            throw new \InvalidArgumentException('A website setting needs a description.');
        }

        $this->type = $type ?? $format?->type()
            ?? throw new \InvalidArgumentException('A website setting needs a type or a format.');

        if (null !== $format && $format->type() !== $this->type) {
            throw new \InvalidArgumentException(\sprintf(
                'The format "%s" is stored as "%s", but the type is "%s".',
                $format::class,
                $format->type()->value,
                $this->type->value,
            ));
        }

        if (\in_array('', $environments, true)) {
            throw new \InvalidArgumentException('An environment must not be empty.');
        }
    }
}
