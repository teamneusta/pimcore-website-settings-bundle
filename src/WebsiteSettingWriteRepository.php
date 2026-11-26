<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle;

/**
 * Writes website settings, matching site and language exactly (no fallback).
 */
interface WebsiteSettingWriteRepository
{
    /**
     * Whether a setting with exactly this name, site and language is stored.
     */
    public function exists(Identifier $identifier): bool;

    /**
     * Whether exactly this setting is stored, with the same type and value.
     */
    public function isStored(WebsiteSetting $websiteSetting): bool;

    public function save(WebsiteSetting $websiteSetting): void;

    public function delete(Identifier $identifier): void;
}
