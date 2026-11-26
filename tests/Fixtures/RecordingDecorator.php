<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Fixtures;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\AbstractWebsiteSettingReaderDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;

final class RecordingDecorator extends AbstractWebsiteSettingReaderDecorator
{
    /** @var list<ReadContext> */
    public array $before = [];

    /** @var list<mixed> */
    public array $after = [];

    public bool $replaceWithNull = false;

    #[\Override]
    protected function beforeRead(ReadContext $context): void
    {
        $this->before[] = $context;
    }

    /**
     * @template T
     *
     * @param T $value
     *
     * @return T|null
     */
    #[\Override]
    protected function afterRead(ReadContext $context, mixed $value): mixed
    {
        $this->after[] = $value;

        return $this->replaceWithNull ? null : $value;
    }
}
