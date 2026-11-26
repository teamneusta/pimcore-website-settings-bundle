<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Controller;

use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\WebsiteSettingDocs;
use Pimcore\Security\User\TokenStorageUserResolver;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Returns the documentation of the website settings to a backend user allowed to edit them.
 *
 * @internal
 */
final readonly class WebsiteSettingDocsController
{
    private const string PERMISSION = 'website_settings';

    public function __construct(
        private WebsiteSettingDocs $docs,
        private TokenStorageUserResolver $userResolver,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        $user = $this->userResolver->getUser();

        if (!$user?->isAllowed(self::PERMISSION)) {
            throw new AccessDeniedHttpException(\sprintf('The permission "%s" is required.', self::PERMISSION));
        }

        return new JsonResponse($this->docs->build($user->getLanguage()));
    }
}
