<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures;

use Neusta\Pimcore\WebsiteSettingsBundle\Migration\MigratesWebsiteSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * Stands in for a Doctrine migration using the trait.
 */
final class WebsiteSettingMigration
{
    use MigratesWebsiteSettings;

    /** @var list<string> */
    public array $messages = [];

    public function add(string|\BackedEnum $name, mixed $value = null, ?string $language = null, ?int $siteId = null, ?Type $type = null): void
    {
        $this->addWebsiteSetting($name, $value, $language, $siteId, $type);
    }

    public function delete(string|\BackedEnum $name, ?string $language = null, ?int $siteId = null): void
    {
        $this->deleteWebsiteSetting($name, $language, $siteId);
    }

    #[\Override]
    protected function write(string $message): void
    {
        $this->messages[] = $message;
    }
}
