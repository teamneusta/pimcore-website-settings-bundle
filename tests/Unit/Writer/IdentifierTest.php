<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Writer;

use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\IntBackedSettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\StringBackedSettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IdentifierTest extends TestCase
{
    #[Test]
    public function name_accepts_a_plain_string(): void
    {
        self::assertSame('shop_name', (new Identifier('shop_name', null, null))->name());
    }

    #[Test]
    public function name_accepts_a_backed_enum_case_resolved_via_its_value(): void
    {
        self::assertSame('shop_name', (new Identifier(StringBackedSettingName::ShopName, null, null))->name());
    }

    #[Test]
    public function name_rejects_an_int_backed_enum_case(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(\sprintf('Website setting names must be strings, but "%s" is backed by int.', IntBackedSettingName::class));

        new Identifier(IntBackedSettingName::ShopName, null, null);
    }

    #[Test]
    public function name_rejects_an_empty_string(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing website setting name.');

        new Identifier('', null, null);
    }

    #[Test]
    public function it_keeps_site_and_language(): void
    {
        $identifier = new Identifier('shop_name', 5, 'de');

        self::assertSame(5, $identifier->siteId());
        self::assertSame('de', $identifier->language());
    }
}
