<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Documentation;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\RowAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingAuditor;
use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\WebsiteSettingDocs;
use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\WebsiteSettingDocsController;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryStoredSettings;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\User;
use Pimcore\Security\User\TokenStorageUserResolver;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Translation\Translator;

final class WebsiteSettingDocsControllerTest extends TestCase
{
    private static function controller(?User $user): WebsiteSettingDocsController
    {
        $catalog = new SettingCatalog([ShopSetting::class]);
        $storedSettings = new InMemoryStoredSettings([]);
        $userResolver = self::createStub(TokenStorageUserResolver::class);
        $userResolver->method('getUser')->willReturn($user);

        return new WebsiteSettingDocsController(
            new WebsiteSettingDocs($catalog, new WebsiteSettingAuditor($catalog, $storedSettings, new RowAuditor('prod')), $storedSettings, new Translator('en')),
            $userResolver,
        );
    }

    private static function user(bool $allowed): User
    {
        $user = new User();
        $user->setLanguage('de');
        $user->setPermission('website_settings', $allowed);

        return $user;
    }

    #[Test]
    public function it_returns_the_documentation_in_the_language_of_the_user(): void
    {
        $entries = json_decode((string) self::controller(self::user(true))()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($entries);

        self::assertContains('Der Name des Shops.', array_column($entries, 'description'));
    }

    #[Test]
    public function it_denies_a_user_without_permission(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        self::controller(self::user(false))();
    }

    #[Test]
    public function it_denies_access_without_user(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        self::controller(null)();
    }
}
