<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\DescribedSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ReadsWebsiteSettingAttributeRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<ReadsWebsiteSettingAttributeRule>
 */
final class ReadsWebsiteSettingAttributeRuleTest extends RuleTestCase
{
    #[\Override]
    protected function getRule(): Rule
    {
        return new ReadsWebsiteSettingAttributeRule(new DescribedSettings([]));
    }

    #[Test]
    public function it_reports_invalid_attributes_and_unknown_class_parameters(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/PHPStan/AttributeReader.php'], [
            ['The class parameter "typ" of #[ReadsWebsiteSetting] is not a parameter of getMistypedDocument().', 17],
            ['The #[ReadsWebsiteSetting] of isInvalid() is invalid: Only an asset, document or object is read with a class, not the type "bool".', 20],
        ]);
    }

    #[Test]
    public function it_reports_invalid_attributes_of_an_anonymous_class(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/PHPStan/anonymous-reader.php'], [
            ['The #[ReadsWebsiteSetting] of isInvalid() is invalid: Only an asset, document or object is read with a class, not the type "bool".', 26],
        ]);
    }
}
