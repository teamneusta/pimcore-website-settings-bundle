<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Reader\Decorator;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\AbstractWebsiteSettingReaderDecorator;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Psr\Log\LoggerInterface;

/**
 * Returns null for a described setting that is not allowed in the kernel environment, whatever is stored.
 * A value that would have taken effect is logged as a warning, once per setting.
 *
 * @internal
 */
final class EnvironmentRestrictingWebsiteSettingReader extends AbstractWebsiteSettingReaderDecorator
{
    /** @var array<string, true> */
    private array $logged = [];

    public function __construct(
        WebsiteSettingReader $inner,
        SettingCatalog $catalog,
        private readonly string $environment,
        private readonly ?LoggerInterface $logger = null,
    ) {
        parent::__construct($inner, $catalog);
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
        $environments = $context->metadata()->environments ?? [];

        if ([] === $environments || \in_array($this->environment, $environments, true)) {
            return $value;
        }

        if (null !== $value && false !== $value && '' !== $value && [] !== $value) {
            $this->logIgnoredOnce($context->name, $environments);
        }

        return null;
    }

    /**
     * @param list<string> $environments
     */
    private function logIgnoredOnce(string $name, array $environments): void
    {
        if (isset($this->logged[$name])) {
            return;
        }

        $this->logged[$name] = true;
        $this->logger?->warning('The website setting "{name}" is configured, but ignored: it is only allowed in the environments "{allowed}" (this is "{environment}").', [
            'name' => $name,
            'allowed' => implode('", "', $environments),
            'environment' => $this->environment,
        ]);
    }
}
