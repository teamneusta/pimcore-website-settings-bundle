<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * Marks a method of a project's own reader as a read of the website setting named by its first argument,
 * so the PHPStan extension checks its calls like those of the {@see WebsiteSettingReader} getters.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final readonly class ReadsWebsiteSetting
{
    /**
     * The type the method reads.
     */
    public Type $type;

    /**
     * The format the method reads with, null if it reads the type only.
     *
     * @var ValueFormat<mixed>|null
     */
    public ?ValueFormat $format;

    /**
     * The parameter of the method that takes the class of the element it reads, null if it has none.
     */
    public ?string $classParameter;

    /**
     * @param Type|null               $type           the type the method reads, like a getter; not needed with a format
     * @param ValueFormat<mixed>|null $format         the format the method reads with, like {@see WebsiteSettingReader::get()}
     * @param string|null             $classParameter the parameter that takes the class of the asset, document or object
     *                                                the method reads, e.g. `type` of `getTypedDocument($setting, $type)`
     *
     * @throws \InvalidArgumentException if neither type nor format is given, the format does not read the type,
     *                                   or a class parameter is given with a format or for a type that is no element
     */
    public function __construct(?Type $type = null, ?ValueFormat $format = null, ?string $classParameter = null)
    {
        if (null !== $classParameter && null !== $format) {
            throw new \InvalidArgumentException('The format gives the class already, the method needs no class parameter.');
        }

        if (null !== $format) {
            if (null !== $type && $type !== $format->type()) {
                throw new \InvalidArgumentException(\sprintf('The format reads the type "%s", not "%s".', $format->type()->value, $type->value));
            }

            $type = $format->type();
        }

        if (null === $type) {
            throw new \InvalidArgumentException('Give the type or the format the method reads.');
        }

        if (null !== $classParameter && !\in_array($type, [Type::Asset, Type::Document, Type::Object], true)) {
            throw new \InvalidArgumentException(\sprintf('Only an asset, document or object is read with a class, not the type "%s".', $type->value));
        }

        $this->type = $type;
        $this->format = $format;
        $this->classParameter = $classParameter;
    }
}
