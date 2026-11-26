<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\ValueFormat;
use Pimcore\Model\DataObject;

/**
 * A data object of the given class, e.g. `new ObjectOf(DataObject\Folder::class)`.
 *
 * Also reads settings declared with a subclass.
 *
 * @template T of DataObject
 *
 * @implements ValueFormat<T>
 */
final readonly class ObjectOf implements ValueFormat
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
        return Type::Object;
    }

    /**
     * @return T
     */
    #[\Override]
    public function convert(mixed $value): DataObject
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
