<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Pimcore\Config;
use Pimcore\Model\Document;
use Pimcore\Model\WebsiteSetting;

/**
 * Uses of Pimcore's API analysed by the ForbiddenPimcoreApiRuleTest; the comments name the expected error.
 */
function pimcoreApi(WebsiteSettingReader $reader, WebsiteSetting $setting): void
{
    // allowed
    $reader->getString('shop_name');
    $setting->getData();
    Document::getById(1);

    // forbidden
    Config::getWebsiteConfig(); // reading all
    Config::getWebsiteConfigValue('shop_name'); // reading one
    WebsiteSetting::getByName('shop_name'); // the model
    WebsiteSetting::getById(1); // by id
    $setting->save(); // saving
    $setting->delete(); // deleting
}
