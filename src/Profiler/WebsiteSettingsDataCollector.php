<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\FormatLabel;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;
use Symfony\Component\HttpKernel\DataCollector\LateDataCollectorInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Shows the website settings read and written in the profiler, with hints from their descriptions.
 *
 * @internal
 *
 * @phpstan-import-type Read from WebsiteSettingTrace
 * @phpstan-import-type Write from WebsiteSettingTrace
 *
 * @phpstan-type Level 'error'|'warning'|'info'|'none'
 * @phpstan-type Note array{level: Level, text: string}
 * @phpstan-type ReadRow array{
 *     name: string,
 *     getter: string,
 *     language: string|null,
 *     siteId: int|null,
 *     fallbackLanguage: string|null,
 *     value: string|null,
 *     fullValue: string|null,
 *     error: string|null,
 *     caller: string|null,
 *     level: Level,
 *     notes: list<Note>,
 * }
 * @phpstan-type SettingRow array{
 *     name: string,
 *     description: string|null,
 *     declared: string|null,
 *     count: int,
 *     level: Level,
 *     notes: list<Note>,
 * }
 * @phpstan-type WriteRow array{
 *     action: 'add'|'update'|'delete',
 *     name: string,
 *     type: string,
 *     language: string|null,
 *     siteId: int|null,
 *     value: string,
 *     fullValue: string|null,
 *     completed: bool,
 *     caller: string|null,
 *     level: Level,
 * }
 * @phpstan-type Collected array{
 *     reads?: list<ReadRow>,
 *     settings?: list<SettingRow>,
 *     writes?: list<WriteRow>,
 *     read_count?: int,
 *     write_count?: int,
 *     environment?: string,
 * }
 */
final class WebsiteSettingsDataCollector extends DataCollector implements LateDataCollectorInterface
{
    public const NAME = 'neusta_pimcore_website_settings';
    public const TEMPLATE = '@NeustaPimcoreWebsiteSettings/Collector/website_settings.html.twig';

    private const SEVERITY = ['none' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];

    public function __construct(
        private readonly WebsiteSettingTrace $trace,
        private readonly SettingCatalog $catalog,
        private readonly TranslatorInterface $translator,
        private readonly string $environment,
        private readonly bool $restrictEnvironments,
    ) {
    }

    #[\Override]
    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        // everything is collected late, to include the reads after the response is sent
    }

    #[\Override]
    public function lateCollect(): void
    {
        $describesSettings = [] !== $this->catalog->all();

        $reads = [];
        $settings = [];
        /** @var array<string, true> $places the places of the reads so far */
        $places = [];
        foreach ($this->trace->reads() as $read) {
            $metadata = $this->catalog->find($read['name'])?->metadata();
            $notes = $this->notes($read, $metadata, $describesSettings);

            // a read repeated at the same place, e.g. in a loop or a template included twice
            if (null !== $place = self::place($read)) {
                if (isset($places[$place])) {
                    $notes[] = ['level' => 'info', 'text' => 'Read more than once at the same place, e.g. in a loop.'];
                }
                $places[$place] = true;
            }
            $reads[] = $row = [...$read, 'level' => self::level($notes), 'notes' => $notes];

            $settings[$read['name']] ??= [
                'name' => $read['name'],
                'description' => $this->description($metadata),
                'declared' => self::declared($metadata),
                'count' => 0,
                'level' => 'none',
                'notes' => [],
            ];
            $setting = &$settings[$read['name']];
            ++$setting['count'];
            $setting['level'] = self::level([$setting, $row]);
            foreach ($notes as $note) {
                if (!\in_array($note, $setting['notes'], true)) {
                    $setting['notes'][] = $note;
                }
            }
            unset($setting);
        }

        $writes = [];
        foreach ($this->trace->writes() as $write) {
            $writes[] = [...$write, 'level' => $write['completed'] ? 'none' : 'error'];
        }

        $this->data = [
            'reads' => $reads,
            'settings' => array_values($settings),
            'writes' => $writes,
            'read_count' => $this->trace->readCount(),
            'write_count' => $this->trace->writeCount(),
            'environment' => $this->environment,
        ];
    }

    #[\Override]
    public function getName(): string
    {
        return self::NAME;
    }

    #[\Override]
    public function reset(): void
    {
        $this->data = [];
        $this->trace->reset();
    }

    /**
     * @return list<ReadRow> in the order they were read, at most {@see WebsiteSettingTrace::LIMIT}
     */
    public function getReads(): array
    {
        return $this->collected()['reads'] ?? [];
    }

    /**
     * @return list<SettingRow> the settings read, each once
     */
    public function getSettings(): array
    {
        return $this->collected()['settings'] ?? [];
    }

    /**
     * @return list<WriteRow> at most {@see WebsiteSettingTrace::LIMIT}
     */
    public function getWrites(): array
    {
        return $this->collected()['writes'] ?? [];
    }

    public function getReadCount(): int
    {
        return $this->collected()['read_count'] ?? 0;
    }

    public function getWriteCount(): int
    {
        return $this->collected()['write_count'] ?? 0;
    }

    public function getEnvironment(): string
    {
        return $this->collected()['environment'] ?? '';
    }

    /**
     * The reads that were rejected and the writes that did not complete.
     */
    public function getErrorCount(): int
    {
        return \count(array_filter([...$this->getReads(), ...$this->getWrites()], static fn (array $row): bool => 'error' === $row['level']));
    }

    public function getWarningCount(): int
    {
        return \count(array_filter($this->getReads(), static fn (array $row): bool => 'warning' === $row['level']));
    }

    public function getLimit(): int
    {
        return WebsiteSettingTrace::LIMIT;
    }

    /**
     * @return Collected
     */
    private function collected(): array
    {
        // the property is untyped in Symfony 6.4, so it cannot be redeclared with this type
        /** @var Collected $data */
        $data = $this->data;

        return $data;
    }

    /**
     * @param Read $read
     *
     * @return list<Note>
     */
    private function notes(array $read, ?Setting $metadata, bool $describesSettings): array
    {
        $notes = [];

        if (null !== $read['error']) {
            $notes[] = ['level' => 'error', 'text' => 'Rejected: ' . $read['error']];
        }

        if (null === $metadata) {
            if ($describesSettings) {
                $notes[] = ['level' => 'info', 'text' => 'Not described.'];
            }

            if ('null' === $read['value']) {
                $notes[] = ['level' => 'warning', 'text' => 'No value stored.'];
            }

            return $notes;
        }

        if (null !== $metadata->deprecated) {
            $notes[] = ['level' => 'warning', 'text' => 'Deprecated: ' . $metadata->deprecated];
        }

        if ($this->isRestricted($metadata)) {
            $text = \sprintf(
                'Ignored in the environment "%s", it is only active in: %s.',
                $this->environment,
                implode(', ', $metadata->environments),
            );

            // the defaults apply outside the environments as well
            if (null !== $metadata->default) {
                $text .= \sprintf(' Its default %s is read instead.', self::json($metadata->default));
            }

            $notes[] = ['level' => 'info', 'text' => $text];

            return $notes;
        }

        if (null !== $metadata->default) {
            // the trace only sees the value returned, not whether the default was used
            $notes[] = ['level' => 'info', 'text' => \sprintf(
                'Has the default %s, used if no value or an empty text is stored.',
                self::json($metadata->default),
            )];
        }

        if ('null' !== $read['value']) {
            return $notes;
        }

        if ($metadata->required) {
            $notes[] = ['level' => 'error', 'text' => 'Required, but no value is stored.'];
        } else {
            $notes[] = ['level' => 'warning', 'text' => 'No value stored.'];
        }

        return $notes;
    }

    /**
     * The setting, how and where it is read; null if the caller is unknown.
     *
     * @param Read $read
     */
    private static function place(array $read): ?string
    {
        if (null === $read['caller']) {
            return null;
        }

        return json_encode([$read['name'], $read['getter'], $read['language'], $read['siteId'], $read['fallbackLanguage'], $read['caller']], \JSON_THROW_ON_ERROR);
    }

    private function isRestricted(Setting $metadata): bool
    {
        if (!$this->restrictEnvironments || [] === $metadata->environments) {
            return false;
        }

        return !\in_array($this->environment, $metadata->environments, true);
    }

    private function description(?Setting $metadata): ?string
    {
        $description = $metadata?->description;
        if ($description instanceof TranslatableInterface) {
            return $description->trans($this->translator);
        }

        return $description;
    }

    /**
     * The declared type and format, e.g. "text, IntValue".
     */
    private static function declared(?Setting $metadata): ?string
    {
        if (null === $metadata) {
            return null;
        }

        if (null === $metadata->format) {
            return $metadata->type->value;
        }

        return $metadata->type->value . ', ' . FormatLabel::of($metadata->format);
    }

    /**
     * The most severe level of the notes or rows.
     *
     * @param list<array{level: Level, ...}> $items
     *
     * @return Level
     */
    private static function level(array $items): string
    {
        $level = 'none';
        foreach ($items as $item) {
            if (self::SEVERITY[$item['level']] > self::SEVERITY[$level]) {
                $level = $item['level'];
            }
        }

        return $level;
    }

    /**
     * A default as written in PHP code, e.g. "20" for a text or false for a bool.
     */
    private static function json(bool|string $default): string
    {
        return json_encode($default, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_THROW_ON_ERROR);
    }
}
