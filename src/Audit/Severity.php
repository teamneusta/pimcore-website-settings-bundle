<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

/**
 * How serious a {@see Finding} is.
 *
 * @internal
 */
enum Severity: string
{
    /**
     * The setting is broken: code that reads it fails or gets a wrong value.
     */
    case Error = 'error';

    /**
     * The setting is unusual, but the code copes with it, e.g. with a fallback.
     */
    case Warning = 'warning';
}
