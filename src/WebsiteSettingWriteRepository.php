<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle;

/**
 * Writes website settings, matching site and language exactly (no fallback).
 */
interface WebsiteSettingWriteRepository
{
    public function save(WebsiteSetting $websiteSetting): void;

    public function delete(Identifier $identifier): void;
}
