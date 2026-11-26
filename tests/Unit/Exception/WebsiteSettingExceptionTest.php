<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Exception;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\WebsiteSettingException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WebsiteSettingExceptionTest extends TestCase
{
    #[Test]
    public function every_exception_of_the_bundle_implements_it(): void
    {
        $files = glob(\dirname(__DIR__, 3) . '/src/Exception/*.php') ?: [];
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $class = 'Neusta\Pimcore\WebsiteSettingsBundle\Exception\\' . basename($file, '.php');

            if (WebsiteSettingException::class !== $class) {
                self::assertTrue(is_subclass_of($class, WebsiteSettingException::class), $class);
            }
        }
    }
}
