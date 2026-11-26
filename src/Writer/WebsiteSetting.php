<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Writer;

use Neusta\Pimcore\WebsiteSettingsBundle\Type;

/**
 * A website setting to write, see {@see WebsiteSettingWriter}.
 */
final readonly class WebsiteSetting
{
    public function __construct(
        private Identifier $identifier,
        private Data $data,
    ) {
    }

    public function identifier(): Identifier
    {
        return $this->identifier;
    }

    public function name(): string
    {
        return $this->identifier->name();
    }

    public function siteId(): ?int
    {
        return $this->identifier->siteId();
    }

    public function language(): ?string
    {
        return $this->identifier->language();
    }

    public function data(): Data
    {
        return $this->data;
    }

    public function type(): Type
    {
        return $this->data->type();
    }

    public function value(): mixed
    {
        return $this->data->value();
    }
}
