<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Documentation;

use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\AddAdminScriptsListener;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Event\BundleManager\PathsEvent;
use Pimcore\Event\BundleManagerEvents;
use Pimcore\Test\KernelTestCase;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class AddAdminScriptsListenerTest extends KernelTestCase
{
    use ConfigurableKernel;

    #[Test]
    public function the_script_is_loaded_only_with_the_admin_ui_classic(): void
    {
        $bundles = self::getContainer()->getParameter('kernel.bundles');
        $eventDispatcher = self::getContainer()->get('event_dispatcher');
        self::assertIsArray($bundles);
        self::assertInstanceOf(EventDispatcherInterface::class, $eventDispatcher);

        $event = $eventDispatcher->dispatch(new PathsEvent(), BundleManagerEvents::JS_PATHS);

        if (isset($bundles['PimcoreAdminBundle'])) {
            self::assertContains(AddAdminScriptsListener::SCRIPT, $event->getPaths());
        } else {
            self::assertNotContains(AddAdminScriptsListener::SCRIPT, $event->getPaths());
        }
    }

    #[Test]
    public function the_script_exists(): void
    {
        self::assertFileExists(\dirname(__DIR__, 3) . '/public/js/website-settings-docs.js');
    }
}
