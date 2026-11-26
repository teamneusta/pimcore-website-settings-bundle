<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

/**
 * An attribute of a project, e.g. to skip tagging the HTTP cache for a setting.
 */
#[\Attribute(\Attribute::TARGET_CLASS_CONSTANT)]
final class WithoutCacheTag
{
}
