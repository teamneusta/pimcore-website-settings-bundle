<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Pimcore\Model\Document;

/**
 * Declarations of #[ReadsWebsiteSetting] analysed by the ReadsWebsiteSettingAttributeRuleTest.
 */
interface AttributeReader
{
    #[ReadsWebsiteSetting(Type::Document, classParameter: 'type')]
    public function getTypedDocument(string $setting, string $type): ?Document;

    #[ReadsWebsiteSetting(Type::Document, classParameter: 'typ')]
    public function getMistypedDocument(string $setting, string $type): ?Document;

    #[ReadsWebsiteSetting(Type::Bool, classParameter: 'class')]
    public function isInvalid(string $setting, string $class): ?bool;

    public function unmarked(string $setting): mixed;
}
