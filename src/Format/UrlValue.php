<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Format;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * An absolute URL, e.g. "https://example.com/terms". Any text is converted (trimmed), but only URLs
 * with one of the schemes are valid.
 *
 * @implements ValueFormat<string>
 */
final readonly class UrlValue implements ValueFormat
{
    /**
     * @param list<string> $schemes
     */
    public function __construct(
        private array $schemes = ['http', 'https'],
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
        if (!\is_string($value)) {
            throw InvalidValue::because('Expected a text.');
        }

        return trim($value);
    }

    #[\Override]
    public function validate(mixed $value): ?string
    {
        $url = \is_string($value) ? trim($value) : '';
        $scheme = parse_url($url, \PHP_URL_SCHEME);

        if (false !== filter_var($url, \FILTER_VALIDATE_URL) && \is_string($scheme) && \in_array(strtolower($scheme), $this->schemes, true)) {
            return null;
        }

        return \sprintf('Expected a URL starting with "%s".', implode('://", "', $this->schemes) . '://');
    }

    #[\Override]
    public function accepts(ValueFormat $declared): bool
    {
        return $declared instanceof self;
    }
}
