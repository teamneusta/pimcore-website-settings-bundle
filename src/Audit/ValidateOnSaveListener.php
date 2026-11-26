<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Pimcore\Event\Model\WebsiteSettingEvent;

/**
 * Rejects saving a described setting with an error of the audit, e.g. a wrong type or an invalid value,
 * in the backend as well as in code. An empty value passes, the backend creates a setting before its value.
 *
 * @internal
 */
final readonly class ValidateOnSaveListener
{
    public function __construct(
        private SettingCatalog $catalog,
        private RowAuditor $rowAuditor,
    ) {
    }

    /**
     * @throws InvalidWebsiteSetting
     */
    public function __invoke(WebsiteSettingEvent $event): void
    {
        $row = WebsiteSettingRow::fromPimcore($event->getWebsiteSetting());

        if (null === $setting = $this->catalog->find($row->name)) {
            return;
        }

        if (null !== $finding = $this->rowAuditor->validate($row->name, $setting->metadata(), $row)) {
            throw InvalidWebsiteSetting::cannotBeSaved($row->name, $finding->message);
        }
    }
}
