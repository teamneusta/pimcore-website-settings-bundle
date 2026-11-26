<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog;

/**
 * An attribute of a project that validates its argument.
 */
#[\Attribute(\Attribute::TARGET_CLASS_CONSTANT)]
final readonly class CacheLifetime
{
    public function __construct(
        public int $seconds,
    ) {
        if ($seconds < 1) {
            throw new \InvalidArgumentException('The cache lifetime must be positive.');
        }
    }
}
