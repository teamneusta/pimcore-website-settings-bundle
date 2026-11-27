<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;

/**
 * A call that reads a website setting of a known name: a getter of the bundle, or a method marked as read.
 *
 * @internal
 */
final readonly class ReadCall
{
    /**
     * @param ReadsWebsiteSetting|null $attribute the marked method's attribute, null for a getter of the bundle
     */
    public function __construct(
        public string $method,
        public ?ReadsWebsiteSetting $attribute,
        public string|\BackedEnum $name,
    ) {
    }
}
