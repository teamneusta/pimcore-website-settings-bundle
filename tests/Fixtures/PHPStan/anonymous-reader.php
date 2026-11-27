<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * A reader of an anonymous class, which PHP cannot reflect while analysing; analysed by the rule tests.
 */
function anonymousReads(?bool $value): ?bool
{
    $reader = new class($value) {
        public function __construct(
            private readonly ?bool $value,
        ) {
        }

        #[ReadsWebsiteSetting(Type::Bool)]
        public function isEnabled(ShopSetting $setting): ?bool
        {
            return $this->value;
        }

        #[ReadsWebsiteSetting(Type::Bool, classParameter: 'class')]
        public function isInvalid(ShopSetting $setting, string $class): ?bool
        {
            return $this->value;
        }
    };

    return $reader->isEnabled(ShopSetting::ShopName); // type
}
