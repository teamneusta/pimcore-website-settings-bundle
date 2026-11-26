<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Integration\Documentation;

use Neusta\Pimcore\TestingFramework\ConfigurableKernel;
use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\WebsiteSettingDocsController;
use PHPUnit\Framework\Attributes\Test;
use Pimcore\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ControllerResolverInterface;
use Symfony\Component\Routing\RouterInterface;

final class WebsiteSettingDocsControllerTest extends KernelTestCase
{
    use ConfigurableKernel;

    private const string PATH = '/admin/neusta/website-settings/docs';

    #[Test]
    public function pimcore_loads_the_route_and_exposes_it_to_the_admin_javascript(): void
    {
        $route = self::router()->getRouteCollection()->get('neusta_pimcore_website_settings_docs');

        self::assertNotNull($route);
        self::assertSame(self::PATH, $route->getPath());
        self::assertTrue($route->getOption('expose'));
    }

    #[Test]
    public function the_route_reaches_the_controller(): void
    {
        $request = Request::create(self::PATH);
        foreach (self::router()->match(self::PATH) as $key => $value) {
            $request->attributes->set((string) $key, $value);
        }

        $resolver = self::getContainer()->get('controller_resolver');
        self::assertInstanceOf(ControllerResolverInterface::class, $resolver);

        self::assertInstanceOf(WebsiteSettingDocsController::class, $resolver->getController($request));
    }

    /**
     * With the Admin UI Classic, its firewall rejects the request; without, the controller does.
     */
    #[Test]
    public function the_endpoint_denies_access_without_backend_user(): void
    {
        $response = self::bootKernel()->handle(Request::create(self::PATH));

        self::assertContains($response->getStatusCode(), [Response::HTTP_FOUND, Response::HTTP_UNAUTHORIZED, Response::HTTP_FORBIDDEN]);
        self::assertStringNotContainsString('"name":', (string) $response->getContent());
    }

    private static function router(): RouterInterface
    {
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);

        return $router;
    }
}
