<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle;

/**
 * The types a website setting can be stored as in Pimcore.
 */
enum Type: string
{
    case Bool = 'bool';
    case Text = 'text';
    case Asset = 'asset';
    case Document = 'document';
    case Object = 'object';
}
