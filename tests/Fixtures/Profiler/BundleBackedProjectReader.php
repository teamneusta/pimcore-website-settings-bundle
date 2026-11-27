<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;

/**
 * Implements the own reader of a project with the reader of the bundle, without marking the methods again.
 */
final readonly class BundleBackedProjectReader implements ProjectReader
{
    public function __construct(
        private WebsiteSettingReader $reader,
    ) {
    }

    #[\Override]
    public function isEnabled(string $name): bool
    {
        return $this->reader->getBool($name) ?? false;
    }

    #[\Override]
    public function unmarked(string $name): ?bool
    {
        return $this->reader->getBool($name);
    }
}
