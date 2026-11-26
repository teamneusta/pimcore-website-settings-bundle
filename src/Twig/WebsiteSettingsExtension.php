<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Adds the Twig function `website_settings()`.
 *
 * @internal
 */
final class WebsiteSettingsExtension extends AbstractExtension
{
    public function __construct(
        private readonly WebsiteSettings $websiteSettings,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('website_settings', $this->websiteSettings(...)),
        ];
    }

    public function websiteSettings(): WebsiteSettings
    {
        return $this->websiteSettings;
    }
}
