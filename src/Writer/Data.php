<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Writer;

use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\Asset;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;

/**
 * The type and value of a website setting to write.
 */
final readonly class Data
{
    private function __construct(
        private Type $type,
        private mixed $value,
    ) {
    }

    public static function bool(?bool $value): self
    {
        return new self(Type::Bool, $value);
    }

    public static function text(int|float|string|null $value): self
    {
        return new self(Type::Text, $value);
    }

    public static function asset(?Asset $value): self
    {
        return new self(Type::Asset, $value?->getId());
    }

    public static function document(?Document $value): self
    {
        return new self(Type::Document, $value?->getId());
    }

    public static function object(?DataObject $value): self
    {
        return new self(Type::Object, $value?->getId());
    }

    public function type(): Type
    {
        return $this->type;
    }

    /**
     * The value as stored by Pimcore: a scalar, or the id of the element.
     */
    public function value(): mixed
    {
        return $this->value;
    }
}
