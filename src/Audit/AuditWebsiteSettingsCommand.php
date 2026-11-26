<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\CI\GithubActionReporter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @internal
 */
#[AsCommand(
    name: self::NAME,
    description: 'Checks the stored website settings against their descriptions. Fails if there are errors.',
)]
final class AuditWebsiteSettingsCommand extends Command
{
    public const string NAME = 'neusta:website-settings:audit';

    private const array FORMATS = ['table', 'json', 'gitlab', 'github'];

    public function __construct(
        private readonly WebsiteSettingAuditor $auditor,
        private readonly FindingLocator $locator,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addOption('errors-only', null, InputOption::VALUE_NONE, 'Do not show warnings');
        $this->addOption('format', null, InputOption::VALUE_REQUIRED, \sprintf('The output format: "%s"', implode('", "', self::FORMATS)), 'table', self::FORMATS);
        $this->addOption('base-path', null, InputOption::VALUE_REQUIRED, 'The directory the paths of the GitLab and GitHub formats are relative to (default: the root of the Git repository)');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = $input->getOption('format');

        if (!\in_array($format, self::FORMATS, true)) {
            $io->error(\sprintf('Unknown format "%s", expected one of "%s".', \is_string($format) ? $format : '', implode('", "', self::FORMATS)));

            return Command::INVALID;
        }

        $findings = $this->auditor->audit();
        $errors = array_values(array_filter($findings, static fn (Finding $finding): bool => $finding->isError()));
        $warningCount = \count($findings) - \count($errors);
        $shown = $input->getOption('errors-only') ? $errors : $findings;
        $basePath = $input->getOption('base-path');
        $basePath = \is_string($basePath) && '' !== $basePath ? $basePath : $this->locator->defaultBasePath();

        match ($format) {
            'table' => $this->table($io, $shown, \count($errors), $warningCount),
            'json' => $output->writeln($this->json(array_map(static fn (Finding $finding): array => [
                'severity' => $finding->severity->value,
                'setting' => $finding->setting,
                'message' => $finding->message,
            ], $shown)), OutputInterface::OUTPUT_RAW),
            'gitlab' => $output->writeln($this->json(array_map(fn (Finding $finding): array => $this->gitLabIssue($finding, $basePath), $shown)), OutputInterface::OUTPUT_RAW),
            'github' => $this->githubAnnotations($output, $shown, $basePath),
        };

        return [] === $errors ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param list<Finding> $shown
     */
    private function table(SymfonyStyle $io, array $shown, int $errorCount, int $warningCount): void
    {
        if ([] !== $shown) {
            $io->table(
                ['Severity', 'Setting', 'Finding'],
                array_map(static fn (Finding $finding): array => [$finding->severity->value, $finding->setting, $finding->message], $shown),
            );
        }

        if (0 === $errorCount) {
            $io->success(\sprintf('No errors found (%d warning(s)).', $warningCount));
        } else {
            $io->error(\sprintf('%d error(s) and %d warning(s) found.', $errorCount, $warningCount));
        }
    }

    /**
     * @param list<Finding> $shown
     */
    private function githubAnnotations(OutputInterface $output, array $shown, string $basePath): void
    {
        $reporter = new GithubActionReporter($output);
        foreach ($shown as $finding) {
            $location = $this->locator->locate($finding, $basePath);
            $message = \sprintf('Website setting "%s": %s', $finding->setting, $finding->message);
            if ($finding->isError()) {
                $reporter->error($message, $location['path'], $location['line']);
            } else {
                $reporter->warning($message, $location['path'], $location['line']);
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $data
     */
    private function json(array $data): string
    {
        return json_encode($data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
    }

    /**
     * An issue of GitLab's code quality report.
     *
     * @return array<string, mixed>
     */
    private function gitLabIssue(Finding $finding, string $basePath): array
    {
        $location = $this->locator->locate($finding, $basePath);

        return [
            'description' => \sprintf('Website setting "%s": %s', $finding->setting, $finding->message),
            'check_name' => 'website-settings-audit',
            'fingerprint' => md5($finding->setting . "\n" . $finding->message),
            'severity' => $finding->isError() ? 'major' : 'minor',
            'location' => ['path' => $location['path'], 'lines' => ['begin' => $location['line']]],
        ];
    }
}
