<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Test;

use Neusta\Pimcore\TestingFramework\PimcoreConfiguration;
use Neusta\Pimcore\WebsiteSettingsBundle\Migration\WebsiteSettingValue;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\PimcoreWebsiteSettingWriter;
use Neusta\Pimcore\WebsiteSettingsBundle\Writer\WebsiteSetting;

/**
 * Stores a website setting for a test of teamneusta/pimcore-testing-framework, and restores the previous one afterwards.
 * The type is taken from the description of the setting, or else from the value, as in migrations.
 * A value that needs the booted kernel, e.g. an element, is returned by a closure or a callable array.
 *
 * @phpstan-type Value bool|int|float|string|array{class-string|object, non-empty-string}|\Closure(): mixed|null
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class WithWebsiteSetting implements PimcoreConfiguration
{
    private ?WebsiteSetting $previous = null;

    /**
     * @param Value $value the value, or a closure (PHP 8.5) or a callable array like `[Fixtures::class, 'folder']`
     *                     that returns it when the test runs; a string is never called, it may name a function
     */
    public function __construct(
        private readonly string|\BackedEnum $name,
        private readonly bool|int|float|string|array|\Closure|null $value = null,
        private readonly ?string $language = null,
        private readonly ?int $siteId = null,
        private readonly ?Type $type = null,
    ) {
    }

    #[\Override]
    public static function requiresBootedKernel(): bool
    {
        return true;
    }

    #[\Override]
    public function apply(): void
    {
        $setting = (new WebsiteSettingValue($this->name, $this->value(), $this->language, $this->siteId, $this->type))->toWebsiteSetting();
        $writer = new PimcoreWebsiteSettingWriter();

        $this->previous = $writer->find($setting->identifier());
        $writer->save($setting);
    }

    #[\Override]
    public function reset(): void
    {
        $writer = new PimcoreWebsiteSettingWriter();

        if (null !== $this->previous) {
            $writer->save($this->previous);
        } else {
            $writer->delete(new Identifier($this->name, $this->siteId, $this->language));
        }
    }

    private function value(): mixed
    {
        if ($this->value instanceof \Closure) {
            return ($this->value)();
        }

        if (!\is_array($this->value)) {
            return $this->value;
        }

        if (!\is_callable($this->value)) {
            throw new \InvalidArgumentException(\sprintf(
                'The value of the website setting "%s" must be a closure or a callable array like [Foo::class, \'bar\'].',
                SettingName::resolve($this->name),
            ));
        }

        return ($this->value)();
    }
}
