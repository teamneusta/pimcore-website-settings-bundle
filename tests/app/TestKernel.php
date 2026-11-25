<?php declare(strict_types=1);

use DAMA\DoctrineTestBundle\DAMADoctrineTestBundle;
use Neusta\Pimcore\TestingFramework\TestKernel as TestingFrameworkTestKernel;
use Neusta\Pimcore\WebsiteSettingsBundle\NeustaPimcoreWebsiteSettingsBundle;
use Pimcore\HttpKernel\BundleCollection\BundleCollection;

final class TestKernel extends TestingFrameworkTestKernel
{
    #[Override]
    public function registerBundlesToCollection(BundleCollection $collection): void
    {
        $collection->addBundle(new DAMADoctrineTestBundle());
        $collection->addBundle(new NeustaPimcoreWebsiteSettingsBundle());
    }
}
