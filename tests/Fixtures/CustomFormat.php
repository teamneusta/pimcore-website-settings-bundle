<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\DataObject\Folder;

/**
 * A project's own format with properties of all kinds.
 *
 * @implements ValueFormat<string>
 */
final readonly class CustomFormat implements ValueFormat
{
    /**
     * @param class-string $class
     * @param list<string> $options
     */
    public function __construct(
        public string $class = Folder::class,
        public string $pattern = '/^\d+$/',
        public int $limit = 3,
        public bool $strict = true,
        public array $options = ['a'],
        public ?\DateTimeImmutable $since = null,
    ) {
    }

    #[\Override]
    public function type(): Type
    {
        return Type::Text;
    }

    #[\Override]
    public function convert(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        return null;
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self;
    }
}
