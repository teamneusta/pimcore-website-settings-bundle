<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Twig;

/**
 * The language templates read website settings in, unless they pass one.
 * Replace the service `neusta_pimcore_website_settings.current_language` to determine it differently.
 */
interface CurrentLanguage
{
    public function language(): ?string;
}
