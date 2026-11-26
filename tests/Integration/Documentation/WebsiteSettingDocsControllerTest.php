<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Documentation;

use Neusta\Pimcore\TestingFramework\Attribute\Kernel\ConfigureRoute;
use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\RouterInterface;

#[ConfigureRoute(__DIR__ . '/../../../config/routes.php')]
final class WebsiteSettingDocsControllerTest extends KernelTestCase
{
    use ConfigurableKernel;

    #[Test]
    public function the_route_is_exposed_to_the_admin_javascript(): void
    {
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);

        $route = $router->getRouteCollection()->get('neusta_pimcore_website_settings_docs');

        self::assertNotNull($route);
        self::assertSame('/website-settings/docs', $route->getPath());
        self::assertTrue($route->getOption('expose'));
    }

    /**
     * Also proves that the route reaches the controller (a 404 would be a NotFoundHttpException).
     */
    #[Test]
    public function the_controller_denies_access_without_backend_user(): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        $this->expectExceptionMessage('The permission "website_settings" is required.');

        self::bootKernel()->handle(Request::create('/website-settings/docs'), HttpKernelInterface::MAIN_REQUEST, false);
    }
}
