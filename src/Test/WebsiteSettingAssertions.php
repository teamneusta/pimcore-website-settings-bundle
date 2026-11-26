<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Test;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidSettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalogValidator;
use PHPUnit\Framework\Assert;

/**
 * Assertions for PHPUnit tests of a project's website settings.
 */
trait WebsiteSettingAssertions
{
    /**
     * Asserts the enums are described as the bundle validates them when the container is built, without a kernel.
     *
     * @param list<class-string> $enums
     * @param list<string>       $environments the known environments, empty to allow any
     */
    public static function assertDescribedWebsiteSettings(array $enums, array $environments = []): void
    {
        $error = null;
        try {
            SettingCatalogValidator::validate($enums, $environments);
        } catch (InvalidSettingCatalog $e) {
            $error = $e->getMessage();
        }

        Assert::assertNull($error, $error ?? '');
    }
}
