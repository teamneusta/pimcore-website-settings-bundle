<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Metadata;

/**
 * A project's string-backed enum of website settings, each case described by a {@see Setting}.
 * Implement it with {@see DescribedByAttribute} and list the enum in the bundle configuration.
 */
interface DescribedWebsiteSetting extends \BackedEnum
{
    /**
     * @throws \LogicException if the case is not described
     */
    public function metadata(): Setting;
}
