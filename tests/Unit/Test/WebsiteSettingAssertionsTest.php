<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Test;

use Neusta\Pimcore\WebsiteSettingsBundle\Test\WebsiteSettingAssertions;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ListingSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\SettingWithInvalidAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

final class WebsiteSettingAssertionsTest extends TestCase
{
    use WebsiteSettingAssertions;

    #[Test]
    public function it_passes_for_described_enums(): void
    {
        self::assertDescribedWebsiteSettings([ShopSetting::class, ListingSetting::class], ['dev', 'prod']);
    }

    #[Test]
    public function it_fails_with_the_reason(): void
    {
        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage(\sprintf('The website setting "%s::Foo" is not described correctly: A website setting needs a description.', SettingWithInvalidAttribute::class));

        self::assertDescribedWebsiteSettings([SettingWithInvalidAttribute::class]);
    }

    #[Test]
    public function it_fails_for_an_unknown_environment(): void
    {
        $this->expectException(ExpectationFailedException::class);

        self::assertDescribedWebsiteSettings([ShopSetting::class], ['dev']);
    }
}
