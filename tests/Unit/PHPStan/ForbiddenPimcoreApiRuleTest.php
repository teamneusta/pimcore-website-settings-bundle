<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\PHPStan\ForbiddenPimcoreApiRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<ForbiddenPimcoreApiRule>
 */
final class ForbiddenPimcoreApiRuleTest extends RuleTestCase
{
    #[\Override]
    protected function getRule(): Rule
    {
        return new ForbiddenPimcoreApiRule();
    }

    #[Test]
    public function it_reports_the_use_of_pimcores_api_for_website_settings(): void
    {
        $reader = 'which bypasses the website settings bundle: use its WebsiteSettingReader instead.';
        $writer = 'which bypasses the website settings bundle: use its WebsiteSettingWriter instead.';

        $this->analyse([__DIR__ . '/../../Fixtures/PHPStan/pimcore-api.php'], [
            ['Calls Pimcore\Config::getWebsiteConfig(), ' . $reader, 21],
            ['Calls Pimcore\Config::getWebsiteConfigValue(), ' . $reader, 22],
            ['Calls Pimcore\Model\WebsiteSetting::getByName(), ' . $reader, 23],
            ['Calls Pimcore\Model\WebsiteSetting::getById(), ' . $reader, 24],
            ['Calls Pimcore\Model\WebsiteSetting::save(), ' . $writer, 25],
            ['Calls Pimcore\Model\WebsiteSetting::delete(), ' . $writer, 26],
        ]);
    }
}
