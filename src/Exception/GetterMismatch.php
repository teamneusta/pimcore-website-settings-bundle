<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Exception;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;

/**
 * A described website setting is read with a getter or format that does not fit its {@see Setting}.
 */
final class GetterMismatch extends \LogicException implements WebsiteSettingException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forRead(ReadContext $context, Setting $declared): self
    {
        return new self(\sprintf(
            '%s()%s cannot read the website setting "%s", which is declared as type "%s"%s.',
            $context->getter,
            null !== $context->format ? \sprintf(' with the format "%s"', $context->format::class) : '',
            $context->name,
            $declared->type->value,
            null !== $declared->format ? \sprintf(' with the format "%s"', $declared->format::class) : '',
        ));
    }
}
