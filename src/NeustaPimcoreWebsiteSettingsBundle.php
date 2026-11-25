<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle;

use Pimcore\Extension\Bundle\AbstractPimcoreBundle;
use Pimcore\Extension\Bundle\Traits\PackageVersionTrait;

final class NeustaPimcoreWebsiteSettingsBundle extends AbstractPimcoreBundle
{
    use PackageVersionTrait;

    #[\Override]
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
