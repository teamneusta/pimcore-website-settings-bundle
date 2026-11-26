<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

use Pimcore\Model\WebsiteSetting\Listing;
use Pimcore\Tool;

/**
 * @internal
 */
final class PimcoreStoredSettings implements StoredSettings
{
    #[\Override]
    public function rows(): iterable
    {
        foreach ((new Listing())->load() as $setting) {
            yield WebsiteSettingRow::fromPimcore($setting);
        }
    }

    #[\Override]
    public function languages(): array
    {
        return array_values(Tool::getValidLanguages());
    }
}
