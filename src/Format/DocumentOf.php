<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\ValueFormat;
use Pimcore\Model\Document;

/**
 * A document of the given class, e.g. `new DocumentOf(Document\Page::class)`.
 *
 * Also reads settings declared with a subclass.
 *
 * @template T of Document
 *
 * @implements ValueFormat<T>
 */
final readonly class DocumentOf implements ValueFormat
{
    /**
     * @param class-string<T> $class
     */
    public function __construct(
        private string $class,
    ) {
    }

    #[\Override]
    public function type(): Type
    {
        return Type::Document;
    }

    /**
     * @return T
     */
    #[\Override]
    public function convert(mixed $value): Document
    {
        if (!$value instanceof $this->class) {
            throw InvalidValue::because(ElementClass::mismatch($this->class, $value));
        }

        return $value;
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        return $value instanceof $this->class ? null : ElementClass::mismatch($this->class, $value);
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self && is_a($declared->class, $this->class, true);
    }
}
