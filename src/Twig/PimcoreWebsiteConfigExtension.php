<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Twig;

use Pimcore\Config;
use Twig\DeprecatedCallableInfo;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Replaces Pimcore's `pimcore_website_config()`: deprecated in favor of `website_settings()`, or removed.
 *
 * A removed function is replaced as well, since Pimcore would take it for a document editable (`pimcore_*`).
 *
 * @internal
 */
final class PimcoreWebsiteConfigExtension extends AbstractExtension
{
    private const string PACKAGE = 'teamneusta/pimcore-website-settings-bundle';
    private const string VERSION = '0.1';

    public function __construct(
        private readonly bool $removed,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        if ($this->removed) {
            return [new TwigFunction('pimcore_website_config', null, ['node_class' => RemovedFunction::class])];
        }

        return [
            new TwigFunction('pimcore_website_config', $this->websiteConfig(...), [
                'deprecation_info' => new DeprecatedCallableInfo(self::PACKAGE, self::VERSION, 'website_settings'),
            ]),
        ];
    }

    /**
     * Reads like Pimcore's function: the whole website config without a key.
     */
    public function websiteConfig(?string $key = null, mixed $default = null, ?string $language = null): mixed
    {
        return Config::getWebsiteConfigValue($key, $default, $language);
    }
}
