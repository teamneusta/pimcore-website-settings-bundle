<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class DefaultedReadTypeExtensionTest extends TypeInferenceTestCase
{
    /**
     * @return iterable<mixed>
     */
    public static function assertions(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/../../Fixtures/PHPStan/defaults.php');
    }

    #[Test]
    #[DataProvider('assertions')]
    public function it_removes_null_from_the_reads_of_settings_with_a_default(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../Fixtures/PHPStan/extension-configured.neon'];
    }
}
