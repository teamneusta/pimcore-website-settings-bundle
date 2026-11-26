<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Metadata;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A text in several languages, given as named arguments: `new LocalizedText(en: 'Shop name', de: 'Name des Shops')`.
 * Falls back from the locale to its language (`de_CH` to `de`), then to the first text.
 */
final readonly class LocalizedText implements TranslatableInterface
{
    /** @var non-empty-array<string, string> */
    private array $texts;

    /**
     * @throws \InvalidArgumentException if no text or a positional argument is given
     */
    public function __construct(string ...$texts)
    {
        $localized = [];
        foreach ($texts as $locale => $text) {
            if (!\is_string($locale)) {
                throw new \InvalidArgumentException('Pass the texts as named arguments, e.g. "en: \'...\'".');
            }

            $localized[$locale] = $text;
        }

        if ([] === $localized) {
            throw new \InvalidArgumentException('A localized text needs at least one text.');
        }

        $this->texts = $localized;
    }

    #[\Override]
    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->find($locale ?? $translator->getLocale()) ?? $this->texts[array_key_first($this->texts)];
    }

    /**
     * Whether there is a text for the locale or its language, without falling back to the first text.
     */
    public function covers(string $locale): bool
    {
        return null !== $this->find($locale);
    }

    private function find(string $locale): ?string
    {
        $locale = str_replace('-', '_', $locale);

        return $this->texts[$locale] ?? $this->texts[strstr($locale, '_', true) ?: $locale] ?? null;
    }
}
