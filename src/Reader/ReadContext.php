<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * A call of a {@see WebsiteSettingReader} getter, as seen by the decorators of the reader.
 */
final readonly class ReadContext
{
    /**
     * @param string                       $name    the resolved setting name
     * @param string                       $getter  the called getter, e.g. "getBool"
     * @param Type                         $type    the type the getter reads
     * @param ValueFormat<mixed>|null      $format  the format given to {@see WebsiteSettingReader::get()}
     * @param DescribedWebsiteSetting|null $setting the described setting, null if there is none
     */
    public function __construct(
        public string $name,
        public string $getter,
        public Type $type,
        public ?ValueFormat $format = null,
        public ?DescribedWebsiteSetting $setting = null,
        public ?string $language = null,
        public ?int $siteId = null,
        public ?string $fallbackLanguage = null,
    ) {
    }

    /**
     * The metadata of the setting, null if it is not described.
     */
    public function metadata(): ?Setting
    {
        return $this->setting?->metadata();
    }

    /**
     * Whether the call fits the declaration: the getter reads the declared type, a format accepts the declared format.
     *
     * @internal
     */
    public function fits(Setting $declared): bool
    {
        if ($declared->type !== $this->type) {
            return false;
        }

        // a getter reads any setting of its type
        if (null === $this->format) {
            return true;
        }

        // a format reads only a setting declared with a format it accepts
        if (null === $declared->format) {
            return false;
        }

        return $this->format->accepts($declared->format);
    }

    /**
     * Whether a missing value is read as the declared default: the getter or format reads the declared type.
     *
     * @internal
     */
    public function receivesDefault(Setting $declared): bool
    {
        if (null === $declared->default) {
            return false;
        }

        // a getter of another type cannot return the default
        return $declared->type === $this->type;
    }

    /**
     * An attribute of the setting, e.g. one of the project; null if it is not described or has none.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    public function attribute(string $class): ?object
    {
        return $this->setting?->attribute($class);
    }
}
