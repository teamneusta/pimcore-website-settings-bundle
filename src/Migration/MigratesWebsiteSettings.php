<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Migration;

use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingRepository;

/**
 * Adds and deletes website settings in Doctrine migrations; see {@see AddWebsiteSettingsMigration} for the simple case.
 */
trait MigratesWebsiteSettings
{
    abstract protected function write(string $message): void;

    /**
     * Adds the setting unless it is stored already for exactly this site and language, so editors' values are kept.
     * The type is taken from the description of the setting, or else from the value.
     *
     * @param mixed $value a bool, a scalar, an element or null
     *
     * @throws \InvalidArgumentException if the type cannot be determined or does not fit, or the value is invalid
     */
    protected function addWebsiteSetting(string|\BackedEnum $name, mixed $value = null, ?string $language = null, ?int $siteId = null, ?Type $type = null): void
    {
        $setting = new WebsiteSettingValue($name, $value, $language, $siteId, $type);
        $repository = new WebsiteSettingRepository();

        if ($repository->exists($setting->identifier())) {
            $this->write(\sprintf('The website setting %s exists already, skipping.', $setting));

            return;
        }

        $repository->save($setting->toWebsiteSetting());
        $this->write(\sprintf('Added the website setting %s.', $setting));
    }

    /**
     * Deletes the setting stored for exactly this site and language.
     */
    protected function deleteWebsiteSetting(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): void
    {
        $setting = new WebsiteSettingValue($name, language: $language, siteId: $siteId);
        $repository = new WebsiteSettingRepository();

        if (!$repository->exists($setting->identifier())) {
            $this->write(\sprintf('The website setting %s does not exist, skipping.', $setting));

            return;
        }

        $repository->delete($setting->identifier());
        $this->write(\sprintf('Deleted the website setting %s.', $setting));
    }
}
