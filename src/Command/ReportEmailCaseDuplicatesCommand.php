<?php

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:security:report-email-case-duplicates',
    description: 'List account emails that differ only by letter case. Does not change data.',
)]
final class ReportEmailCaseDuplicatesCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $found = false;

        foreach (['user', 'carrier', 'manager'] as $table) {
            $rows = $this->connection->fetchAllAssociative(
                sprintf(
                    'SELECT LOWER(email) AS email_key, COUNT(*) AS cnt, STRING_AGG(email, \', \' ORDER BY email) AS variants
                     FROM "%s"
                     GROUP BY LOWER(email)
                     HAVING COUNT(*) > 1
                     ORDER BY email_key',
                    $table,
                ),
            );

            if ($rows === []) {
                $io->writeln(sprintf('%s: no case-only duplicates', $table));
                continue;
            }

            $found = true;
            $io->section($table);
            foreach ($rows as $row) {
                $io->writeln(sprintf('%s (%s): %s', $row['email_key'], $row['cnt'], $row['variants']));
            }
        }

        return $found ? Command::FAILURE : Command::SUCCESS;
    }
}
