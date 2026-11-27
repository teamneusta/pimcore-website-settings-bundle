<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\PimcoreWebsiteSettingWriter;

/**
 * A migration that only adds website settings: list them in {@see self::websiteSettings()},
 * description, up and down follow from it.
 */
abstract class AddWebsiteSettingsMigration extends AbstractMigration
{
    use MigratesWebsiteSettings;

    /**
     * @return iterable<WebsiteSettingValue>
     */
    abstract protected function websiteSettings(): iterable;

    #[\Override]
    public function getDescription(): string
    {
        $settings = array_map(strval(...), [...$this->websiteSettings()]);

        return \sprintf('Adds the website setting%s %s.', 1 === \count($settings) ? '' : 's', implode(', ', $settings));
    }

    /**
     * Adds the settings that are not stored yet.
     */
    #[\Override]
    public function up(Schema $schema): void
    {
        foreach ($this->websiteSettings() as $setting) {
            $this->addWebsiteSetting($setting->name, $setting->value, $setting->language, $setting->siteId, $setting->type);
        }
    }

    /**
     * Deletes the settings that still have the value of this migration; changed ones are kept.
     * One stored with the same value before up() cannot be told apart and is deleted as well.
     */
    #[\Override]
    public function down(Schema $schema): void
    {
        $writer = new PimcoreWebsiteSettingWriter();

        foreach ($this->websiteSettings() as $setting) {
            if ($writer->exists($setting->identifier()) && !$writer->isStored($setting->toWebsiteSetting())) {
                $this->write(\sprintf('The website setting %s has another value, keeping it.', $setting));

                continue;
            }

            $this->deleteWebsiteSetting($setting->name, $setting->language, $setting->siteId);
        }
    }
}
