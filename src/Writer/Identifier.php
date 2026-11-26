<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Writer;

use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;

/**
 * The exact identity of a stored website setting: name, site and language.
 */
final readonly class Identifier
{
    private string $name;

    /**
     * @throws \InvalidArgumentException if $name is empty, or a `BackedEnum` case backed by an int
     */
    public function __construct(
        string|\BackedEnum $name,
        private ?int $siteId,
        private ?string $language,
    ) {
        $name = SettingName::resolve($name);

        if ('' === $name) {
            throw new \InvalidArgumentException('Missing website setting name.');
        }

        $this->name = $name;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function siteId(): ?int
    {
        return $this->siteId;
    }

    public function language(): ?string
    {
        return $this->language;
    }
}
