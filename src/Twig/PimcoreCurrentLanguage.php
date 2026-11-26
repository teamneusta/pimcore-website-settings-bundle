<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Twig;

use Pimcore\Localization\LocaleServiceInterface;

/**
 * The locale of the current request, as Pimcore determines it for documents.
 *
 * @internal
 */
final readonly class PimcoreCurrentLanguage implements CurrentLanguage
{
    public function __construct(
        private LocaleServiceInterface $localeService,
    ) {
    }

    #[\Override]
    public function language(): ?string
    {
        return $this->localeService->getLocale();
    }
}
