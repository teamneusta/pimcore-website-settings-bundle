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
     * @param Type|null               $type   the type the method reads, like a getter; not needed with a format
     * @param ValueFormat<mixed>|null $format the format the method reads with, like {@see WebsiteSettingReader::get()}
     *
     * @throws \InvalidArgumentException if neither is given, or the format does not read the type
     */
    public function __construct(?Type $type = null, ?ValueFormat $format = null)
    {
        if (null !== $format) {
            if (null !== $type && $type !== $format->type()) {
                throw new \InvalidArgumentException(\sprintf('The format reads the type "%s", not "%s".', $format->type()->value, $type->value));
            }

            $type = $format->type();
        }

        if (null === $type) {
            throw new \InvalidArgumentException('Give the type or the format the method reads.');
        }

        $this->type = $type;
        $this->format = $format;
    }
}
