<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * The own reader of a project, marked on its interface.
 */
interface ProjectReader
{
    #[ReadsWebsiteSetting(Type::Bool)]
    public function isEnabled(string $name): bool;

    public function unmarked(string $name): ?bool;
}
