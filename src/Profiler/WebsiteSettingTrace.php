<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\FormatLabel;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Pimcore\Event\WebsiteSettingEvents;
use Pimcore\Model\Element\ElementInterface;
use Pimcore\Model\WebsiteSetting as PimcoreWebsiteSetting;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Template;

/**
 * Records the website settings read and written, as plain strings for the profiler.
 * Keeps at most {@see self::LIMIT} reads and writes in detail, so a long debug run does not exhaust the memory.
 *
 * @internal
 *
 * @phpstan-type Read array{
 *     name: string,
 *     getter: string,
 *     language: string|null,
 *     siteId: int|null,
 *     fallbackLanguage: string|null,
 *     value: string|null,
 *     fullValue: string|null,
 *     error: string|null,
 *     caller: string|null,
 * }
 * @phpstan-type Write array{
 *     action: 'add'|'update'|'delete',
 *     name: string,
 *     type: string,
 *     language: string|null,
 *     siteId: int|null,
 *     value: string,
 *     fullValue: string|null,
 *     completed: bool,
 *     caller: string|null,
 * }
 */
final class WebsiteSettingTrace implements ResetInterface
{
    public const LIMIT = 1000;

    /** @var list<Read> */
    private array $reads = [];
    private int $readCount = 0;

    /** @var array<int, Write> */
    private array $writes = [];
    private int $writeCount = 0;

    /** @var array<int, int> the index of the pending write by the id of the Pimcore model */
    private array $pendingWrites = [];

    /** @var list<string>|null */
    private ?array $skippedPaths = null;

    /** @var array<string, bool> whether a method reads website settings, by "class::method" */
    private array $readers = [];

    public function __construct(
        private readonly string $projectDir,
    ) {
    }

    /**
     * Calls the read and records it with its value, or with the exception it throws.
     *
     * @template T
     *
     * @param ValueFormat<mixed>|null $format
     * @param \Closure(): T           $read
     *
     * @return T
     */
    public function read(
        string|\BackedEnum $name,
        string $getter,
        ?ValueFormat $format,
        ?string $language,
        ?int $siteId,
        ?string $fallbackLanguage,
        \Closure $read,
    ): mixed {
        // an int-backed name throws before anything is read, there is nothing to trace
        $resolvedName = SettingName::resolve($name);

        if (++$this->readCount > self::LIMIT) {
            return $read();
        }

        $caller = $this->caller();
        $record = static fn (?string $value, ?string $fullValue, ?string $error): array => [
            'name' => $resolvedName,
            'getter' => null === $format ? $getter : \sprintf('%s(%s)', $getter, FormatLabel::of($format)),
            'language' => $language,
            'siteId' => $siteId,
            'fallbackLanguage' => $fallbackLanguage,
            'value' => $value,
            'fullValue' => $fullValue,
            'error' => $error,
            'caller' => $caller,
        ];

        try {
            $value = $read();
        } catch (\Throwable $exception) {
            $this->reads[] = $record(null, null, \sprintf('%s: %s', get_debug_type($exception), $exception->getMessage()));

            throw $exception;
        }

        $description = self::describe($value);
        $this->reads[] = $record($description, self::describeInFull($value, $description), null);

        return $value;
    }

    /**
     * Records that Pimcore is about to save or delete a setting; it is completed by {@see self::completeWrite()}.
     *
     * @param 'add'|'update'|'delete' $action
     */
    public function startWrite(PimcoreWebsiteSetting $setting, string $action): void
    {
        if (++$this->writeCount > self::LIMIT) {
            return;
        }

        $description = self::describe($setting->getData());
        $this->writes[] = [
            'action' => $action,
            'name' => $setting->getName(),
            'type' => $setting->getType() ?? '',
            'language' => '' === $setting->getLanguage() ? null : $setting->getLanguage(),
            'siteId' => $setting->getSiteId() ?: null,
            'value' => $description,
            'fullValue' => self::describeInFull($setting->getData(), $description),
            'completed' => false,
            'caller' => $this->caller(),
        ];
        $this->pendingWrites[spl_object_id($setting)] = array_key_last($this->writes);
    }

    public function completeWrite(PimcoreWebsiteSetting $setting): void
    {
        $id = spl_object_id($setting);
        if (null === $index = $this->pendingWrites[$id] ?? null) {
            return;
        }

        $this->writes[$index]['completed'] = true;
        unset($this->pendingWrites[$id]);
    }

    /**
     * @return list<Read>
     */
    public function reads(): array
    {
        return $this->reads;
    }

    /**
     * The number of reads, including those beyond the limit.
     */
    public function readCount(): int
    {
        return $this->readCount;
    }

    /**
     * @return list<Write>
     */
    public function writes(): array
    {
        return array_values($this->writes);
    }

    /**
     * The number of writes, including those beyond the limit.
     */
    public function writeCount(): int
    {
        return $this->writeCount;
    }

    #[\Override]
    public function reset(): void
    {
        $this->reads = [];
        $this->readCount = 0;
        $this->writes = [];
        $this->writeCount = 0;
        $this->pendingWrites = [];
    }

    /**
     * A short text of a value, e.g. `"text"`, `[1, 2]` or `Page · #12 · /en/home`,
     * so the profile keeps no Pimcore element.
     */
    private static function describe(mixed $value, bool $fullClassNames = false): string
    {
        if ($value instanceof ElementInterface) {
            return \sprintf('%s · #%s · %s', self::className($value, $fullClassNames), $value->getId(), $value->getRealFullPath());
        }

        if ($value instanceof \UnitEnum) {
            return self::className($value, $fullClassNames) . '::' . $value->name;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DATE_ATOM);
        }

        if (\is_array($value)) {
            return '[' . implode(', ', array_map(static fn (mixed $item): string => self::describe($item, $fullClassNames), $value)) . ']';
        }

        if (\is_object($value)) {
            return self::className($value, $fullClassNames);
        }

        if (\is_resource($value)) {
            return get_debug_type($value);
        }

        return json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION | \JSON_INVALID_UTF8_SUBSTITUTE) ?: '?';
    }

    /**
     * The value with the full class names, e.g. for a tooltip, or null if it is the same as its short description.
     */
    private static function describeInFull(mixed $value, string $description): ?string
    {
        $full = self::describe($value, true);

        if ($full === $description) {
            return null;
        }

        return $full;
    }

    /**
     * The class name, by default without its namespace, e.g. `Page` instead of `Pimcore\Model\Document\Page`.
     */
    private static function className(object $value, bool $full): string
    {
        $class = get_debug_type($value);
        $position = strrpos($class, '\\');

        if ($full || false === $position) {
            return $class;
        }

        return substr($class, $position + 1);
    }

    /**
     * Where the setting is read or written, e.g. `src/Controller/HomeController.php:12` or `home.html.twig:5`,
     * skipping the frames of this bundle, Twig, Pimcore's models and events, the event dispatcher
     * and the methods marked with {@see ReadsWebsiteSetting}. A read while a template is rendered, e.g. in a Twig
     * extension, shows the template with the PHP code, e.g. `home.html.twig:5 (via src/Twig/AppExtension.php:20)`.
     */
    private function caller(): ?string
    {
        $trace = debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT | \DEBUG_BACKTRACE_IGNORE_ARGS, 50);
        $location = null;

        foreach ($trace as $i => $frame) {
            if (!isset($frame['file'], $frame['line'])) {
                continue;
            }

            // the frame was called from the function of the next frame, e.g. a compiled Twig template
            $function = $trace[$i + 1] ?? [];

            // the code of the compiled template itself, not of Twig's base class; also without cache, when it is eval()'d
            $template = $function['object'] ?? null;
            // @phpstan-ignore instanceof.internalClass (only the compiled template knows its name and source lines, like for Symfony's dump())
            if ($template instanceof Template && $template::class === ($function['class'] ?? null)) {
                return $this->templateLocation($template, $frame['line'], $location);
            }

            if ($this->isSkipped($frame['file'])) {
                continue;
            }

            // a project's own reader, e.g. with specialized getters, is skipped like this bundle
            if ($this->readsWebsiteSetting($function)) {
                continue;
            }

            // keep looking for a template that renders it
            $location ??= $this->relativePath($frame['file']) . ':' . $frame['line'];
        }

        return $location;
    }

    /**
     * @param string|null $via the PHP code the template called, if it did not read the setting itself
     */
    private function templateLocation(Template $template, int $compiledLine, ?string $via): string // @phpstan-ignore parameter.internalClass (see above)
    {
        $location = $template->getTemplateName(); // @phpstan-ignore method.internalClass (see above)

        // maps the compiled lines to the template lines, from the last to the first, like Twig's errors
        foreach ($template->getDebugInfo() as $line => $templateLine) { // @phpstan-ignore method.internalClass (see above)
            if ($line <= $compiledLine) {
                $location .= ':' . $templateLine;
                break;
            }
        }

        if (null === $via) {
            return $location;
        }

        return $location . ' (via ' . $via . ')';
    }

    /**
     * Whether the function of a frame is a method marked with {@see ReadsWebsiteSetting},
     * or implements or overrides one.
     *
     * @param array{function?: string, class?: class-string, object?: object, ...} $frame
     */
    private function readsWebsiteSetting(array $frame): bool
    {
        if (!isset($frame['class'], $frame['function'])) {
            return false;
        }

        // the class of the object, since the class of the frame is the one declaring the method
        $class = $frame['class'];
        if (isset($frame['object'])) {
            $class = $frame['object']::class;
        }

        return $this->readers[$class . '::' . $frame['function']] ??= self::isMarked($class, $frame['function']);
    }

    private static function isMarked(string $class, string $method): bool
    {
        foreach ([$class, ...class_parents($class) ?: [], ...class_implements($class) ?: []] as $type) {
            if (!method_exists($type, $method)) {
                continue;
            }

            if ([] !== (new \ReflectionMethod($type, $method))->getAttributes(ReadsWebsiteSetting::class)) {
                return true;
            }
        }

        return false;
    }

    private function isSkipped(string $file): bool
    {
        foreach ($this->skippedPaths ??= self::skippedPaths() as $path) {
            if (str_starts_with($file, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function skippedPaths(): array
    {
        $paths = [\dirname(__DIR__) . \DIRECTORY_SEPARATOR];
        // the directory of WebsiteSettingEvents also holds the trait that dispatches Pimcore's events
        $classes = [Environment::class, PimcoreWebsiteSetting::class, WebsiteSettingEvents::class, EventDispatcher::class];
        foreach ($classes as $class) {
            if (class_exists($class) && false !== $file = (new \ReflectionClass($class))->getFileName()) {
                $paths[] = \dirname($file) . \DIRECTORY_SEPARATOR;
            }
        }

        return $paths;
    }

    private function relativePath(string $file): string
    {
        $prefix = rtrim($this->projectDir, \DIRECTORY_SEPARATOR) . \DIRECTORY_SEPARATOR;

        return str_starts_with($file, $prefix) ? substr($file, \strlen($prefix)) : $file;
    }
}
