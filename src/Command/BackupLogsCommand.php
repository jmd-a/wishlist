<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\LogArchiver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:logs:backup', 'Archives the previous month of container logs')]
final readonly class BackupLogsCommand
{
    public function __construct(
        private LogArchiver $logArchiver,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $path = $this->logArchiver->archivePreviousMonth();
        $io->success(null === $path ? 'No logs for the previous month.' : $path);

        return Command::SUCCESS;
    }
}
