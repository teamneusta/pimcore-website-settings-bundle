<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

/**
 * Has a getter of the same name, but is no WebsiteSettingReader.
 */
final class OtherReader
{
    public function getBool(\BackedEnum $name): void
    {
    }
}
