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
     * The value used if none is stored, as stored: a bool, or a text.
     */
    public bool|string|null $default;

    /**
     * @param string|TranslatableInterface $description  for editors, who cannot see the code; also state the fallback if the setting is missing
     * @param Type|null                    $type         the stored type, taken from $format if omitted
     * @param ValueFormat<mixed>|null      $format       how the stored value is read; without, as its raw Pimcore type
     * @param \UnitEnum|null               $group        topic of the setting, to group the backend documentation
     * @param bool                         $localized    one value per language is expected
     * @param bool                         $siteSpecific values per site are expected
     * @param bool                         $required     a missing or empty value is an error, there is no fallback
     * @param list<string>                 $environments the kernel environments the setting may be active in, empty for all
     * @param bool|int|float|string|null   $default      the value used if none is stored, as stored (numbers as text); not for elements
     * @param string|null                  $deprecated   why the setting should not be used anymore, e.g. "Use x instead."
     *
     * @throws \InvalidArgumentException if the description is empty, neither type nor format is given, they differ,
     *                                   or the default does not fit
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
        bool|int|float|string|null $default = null,
        public ?string $deprecated = null,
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

        if (null !== $deprecated && '' === trim($deprecated)) {
            throw new \InvalidArgumentException('A deprecated website setting needs a reason.');
        }

        $this->default = null === $default ? null : $this->storedDefault($default, $required);
    }

    private function storedDefault(bool|int|float|string $default, bool $required): bool|string
    {
        if ($required) {
            throw new \InvalidArgumentException('A required website setting cannot have a default.');
        }

        $stored = match (true) {
            Type::Bool === $this->type && \is_bool($default) => $default,
            Type::Text === $this->type && !\is_bool($default) => (string) $default,
            default => throw new \InvalidArgumentException(\sprintf(
                'A default of type "%s" does not fit the type "%s".',
                get_debug_type($default),
                $this->type->value,
            )),
        };

        if (null !== $reason = $this->format?->validate($stored)) {
            throw new \InvalidArgumentException(\sprintf('The default is invalid: %s', $reason));
        }

        return $stored;
    }
}
