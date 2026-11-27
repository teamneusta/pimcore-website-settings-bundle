<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\DescribedSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ReadWebsiteSettingRule;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\WebsiteSettingReads;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\ShopSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan\ElementSetting;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<ReadWebsiteSettingRule>
 */
final class ReadWebsiteSettingRuleTest extends RuleTestCase
{
    private const string FORMAT = 'Neusta\Pimcore\WebsiteSettingsBundle\Format\\';

    #[\Override]
    protected function getRule(): Rule
    {
        $settings = new DescribedSettings([ShopSetting::class, ElementSetting::class]);

        return new ReadWebsiteSettingRule(new WebsiteSettingReads($settings), $settings);
    }

    #[Test]
    public function it_reports_the_reads_that_do_not_fit_the_description(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/PHPStan/reads.php'], [
            ['getBool() cannot read the website setting "max_items", which is declared as type "text" with the format "' . self::FORMAT . 'IntValue".', 38],
            ['getBool() cannot read the website setting "max_items", which is declared as type "text" with the format "' . self::FORMAT . 'IntValue".', 39],
            ['getDocument() cannot read the website setting "shop_name", which is declared as type "text".', 40],
            ['get() with the format "' . self::FORMAT . 'DateValue" cannot read the website setting "max_items", which is declared as type "text" with the format "' . self::FORMAT . 'IntValue".', 41],
            ['get() with the format "' . self::FORMAT . 'IntValue" cannot read the website setting "shop_name", which is declared as type "text".', 42],
            ['get() cannot read the website setting "shop_name" with a format, it is declared as type "text" without one.', 43],
            ['get() with the format "' . self::FORMAT . 'ObjectOf" cannot read the website setting "max_items", which is declared as type "text" with the format "' . self::FORMAT . 'IntValue".', 44],
            ['Reads the deprecated website setting "legacy_teaser": Use the teaser of the category instead.', 47],
            ['Website setting names must be strings, but "Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\Catalog\IntBackedSetting" is backed by int.', 50],
        ]);
    }

    #[Test]
    public function it_reports_the_reads_of_methods_marked_as_reads(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/PHPStan/own-reader.php'], [
            ['isEnabled() cannot read the website setting "shop_name", which is declared as type "text".', 22],
            ['getInt() with the format "' . self::FORMAT . 'IntValue" cannot read the website setting "shop_name", which is declared as type "text".', 23],
            ['getInt() with the format "' . self::FORMAT . 'IntValue" cannot read the website setting "maintenance_mode", which is declared as type "bool".', 24],
            ['getTypedDocument() cannot read the website setting "product_folder", which is declared as type "object" with the format "' . self::FORMAT . 'ObjectOf".', 25],
            ['getTypedObject() cannot read the website setting "product_folder" as "Pimcore\Model\DataObject\Concrete", it is declared with the format "ObjectOf(Folder)".', 32],
            ['getTypedObject() cannot read the website setting "product_folder" as "Pimcore\Model\DataObject\Concrete", it is declared with the format "ObjectOf(Folder)".', 33],
        ]);
    }

    #[Test]
    public function it_reports_the_reads_of_an_anonymous_class(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/PHPStan/anonymous-reader.php'], [
            ['isEnabled() cannot read the website setting "shop_name", which is declared as type "text".', 33],
        ]);
    }

    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon'];
    }
}
