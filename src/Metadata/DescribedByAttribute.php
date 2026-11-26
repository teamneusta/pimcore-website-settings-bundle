<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Metadata;

/**
 * Reads the metadata of a {@see DescribedWebsiteSetting} case from its {@see Setting} attribute.
 *
 * @phpstan-require-implements DescribedWebsiteSetting
 */
trait DescribedByAttribute
{
    #[\Override]
    public function metadata(): Setting
    {
        /** @var array<string, Setting> $metadata */
        static $metadata = [];

        return $metadata[$this->name] ??= ((new \ReflectionEnumBackedCase(self::class, $this->name))
            ->getAttributes(Setting::class)[0] ?? null)
            ?->newInstance()
            ?? throw new \LogicException(\sprintf('The website setting "%s::%s" has no #[Setting] attribute.', self::class, $this->name));
    }
}
