<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Documentation;

use Pimcore\Event\BundleManager\PathsEvent;

/**
 * Adds the documentation of the website settings to the Admin UI Classic.
 *
 * @internal
 */
final class AddAdminScriptsListener
{
    public const string SCRIPT = '/bundles/neustapimcorewebsitesettings/js/website-settings-docs.js';

    public function __invoke(PathsEvent $event): void
    {
        $event->addPaths([self::SCRIPT]);
    }
}
