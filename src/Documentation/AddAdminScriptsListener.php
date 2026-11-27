<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Documentation;

use Pimcore\Event\BundleManager\PathsEvent;

/**
 * Adds the documentation of the website settings to the Admin UI Classic
 * and makes its website settings grid revert changes that were not saved.
 *
 * @internal
 */
final class AddAdminScriptsListener
{
    public const array SCRIPTS = [
        '/bundles/neustapimcorewebsitesettings/js/website-settings-docs.js',
        '/bundles/neustapimcorewebsitesettings/js/website-settings-grid.js',
    ];

    public function __invoke(PathsEvent $event): void
    {
        $event->addPaths(self::SCRIPTS);
    }
}
