<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\StoredSettings;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingRow;

final class InMemoryStoredSettings implements StoredSettings
{
    /**
     * @param list<WebsiteSettingRow> $rows
     * @param list<string>            $languages
     */
    public function __construct(
        private readonly array $rows,
        private readonly array $languages = ['en'],
    ) {
    }

    #[\Override]
    public function rows(): iterable
    {
        return $this->rows;
    }

    #[\Override]
    public function languages(): array
    {
        return $this->languages;
    }
}
