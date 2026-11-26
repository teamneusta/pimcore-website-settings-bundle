<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

/**
 * The website settings stored in Pimcore and the languages they are expected in.
 *
 * @internal
 */
interface StoredSettings
{
    /**
     * @return iterable<WebsiteSettingRow>
     */
    public function rows(): iterable;

    /**
     * @return list<string> the languages a localized setting is expected in
     */
    public function languages(): array;
}
