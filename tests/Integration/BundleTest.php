<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration;

use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\WebsiteSettingsBundle\NeustaPimcoreWebsiteSettingsBundle;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;

final class BundleTest extends KernelTestCase
{
    use ConfigurableKernel;

    #[Test]
    public function it_boots_without_configuration(): void
    {
        self::assertInstanceOf(NeustaPimcoreWebsiteSettingsBundle::class, self::bootKernel()->getBundle('NeustaPimcoreWebsiteSettingsBundle'));
    }
}
