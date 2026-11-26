<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator\DeprecationTriggeringWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\InMemoryWebsiteConfig;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DeprecationTriggeringWebsiteSettingReaderTest extends TestCase
{
    private static function reader(): DeprecationTriggeringWebsiteSettingReader
    {
        return new DeprecationTriggeringWebsiteSettingReader(
            new PimcoreWebsiteSettingReader(new InMemoryWebsiteConfig(['legacy_teaser' => true, 'page_size' => '20'])),
            new SettingCatalog([ListingSetting::class]),
        );
    }

    #[Test]
    #[IgnoreDeprecations]
    public function it_triggers_a_deprecation_for_a_deprecated_setting(): void
    {
        $this->expectUserDeprecationMessage('The website setting "legacy_teaser" is deprecated: Use the teaser of the category instead.');

        self::assertTrue(self::reader()->getBool('legacy_teaser'));
    }

    #[Test]
    public function it_triggers_nothing_for_another_setting(): void
    {
        // the tests fail on any deprecation of our code
        self::assertSame('20', self::reader()->getString(ListingSetting::PageSize));
    }
}
