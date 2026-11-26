<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Command;

use Neusta\Pimcore\WebsiteSettingsBundle\Audit\Finding;
use Neusta\Pimcore\WebsiteSettingsBundle\Audit\WebsiteSettingAuditor;
use Symfony\Component\Console\Attribute\AsCommand;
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

    public function __construct(
        private readonly WebsiteSettingAuditor $auditor,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addOption('errors-only', null, InputOption::VALUE_NONE, 'Do not show warnings');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $findings = $this->auditor->audit();
        $errors = array_values(array_filter($findings, static fn (Finding $finding): bool => $finding->isError()));
        $warningCount = \count($findings) - \count($errors);

        if ([] !== $shown = $input->getOption('errors-only') ? $errors : $findings) {
            $io->table(
                ['Severity', 'Setting', 'Finding'],
                array_map(static fn (Finding $finding): array => [$finding->severity->value, $finding->setting, $finding->message], $shown),
            );
        }

        if ([] !== $errors) {
            $io->error(\sprintf('%d error(s) and %d warning(s) found.', \count($errors), $warningCount));

            return Command::FAILURE;
        }

        $io->success(\sprintf('No errors found (%d warning(s)).', $warningCount));

        return Command::SUCCESS;
    }
}
