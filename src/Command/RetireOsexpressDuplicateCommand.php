<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\BaseDBO;
use App\Entity\User;
use App\Repository\RefreshTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Disables the unused Info@ duplicate and frees the case-insensitive login.
 * Default is a dry run. Production must be changed only with --apply.
 */
#[AsCommand(
    name: 'app:user:retire-osexpress-duplicate',
    description: 'Disable Info@osexpress.eu and rename it to info+old@osexpress.eu. Dry-run unless --apply.',
)]
final class RetireOsexpressDuplicateCommand extends Command
{
    private const RETIRE_ID = '019f3b42-24aa-7a02-adc5-a886758680d0';
    private const RETIRE_EMAIL = 'Info@osexpress.eu';
    private const KEEP_ID = '01a207fe-906d-7790-bb75-b3532e9c8c26';
    private const KEEP_EMAIL = 'info@osexpress.eu';
    private const NEW_EMAIL = 'info+old@osexpress.eu';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RefreshTokenRepository $refreshTokenRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Write the change. Without this flag the command only checks and prints SQL.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $apply = (bool) $input->getOption('apply');

        $retire = $this->em->find(User::class, self::RETIRE_ID);
        $keep = $this->em->find(User::class, self::KEEP_ID);
        $errors = [];

        if (!$retire instanceof User) {
            $errors[] = 'Retire account ' . self::RETIRE_ID . ' was not found.';
        } elseif ($retire->getEmail() !== self::RETIRE_EMAIL) {
            $errors[] = sprintf('Retire account email is "%s", expected "%s".', (string) $retire->getEmail(), self::RETIRE_EMAIL);
        }

        if (!$keep instanceof User) {
            $errors[] = 'Keep account ' . self::KEEP_ID . ' was not found.';
        } elseif ($keep->getEmail() !== self::KEEP_EMAIL) {
            $errors[] = sprintf('Keep account email is "%s", expected "%s".', (string) $keep->getEmail(), self::KEEP_EMAIL);
        }

        $taken = $this->em->getRepository(User::class)->findOneBy(['email' => self::NEW_EMAIL]);
        if ($taken instanceof User && (string) $taken->getId() !== self::RETIRE_ID) {
            $errors[] = 'Email ' . self::NEW_EMAIL . ' is already used by ' . (string) $taken->getId() . '.';
        }

        if ($retire instanceof User) {
            $orderCount = (int) $this->em->createQuery(
                'SELECT COUNT(o.id) FROM App\Entity\Order o WHERE o.sender = :user'
            )->setParameter('user', $retire)->getSingleScalarResult();
            if ($orderCount > 0) {
                $errors[] = sprintf('Retire account has %d order(s). Refusing to change it.', $orderCount);
            }
        }

        $io->writeln('Planned SQL:');
        $io->writeln(sprintf(
            "UPDATE \"user\" SET email = '%s', state = %d, updated_at = NOW() WHERE id = '%s' AND email = '%s';",
            self::NEW_EMAIL,
            BaseDBO::BASE_STATE['DISABLED'],
            self::RETIRE_ID,
            self::RETIRE_EMAIL,
        ));
        $io->writeln(sprintf("DELETE FROM refresh_token WHERE user_id = '%s';", self::RETIRE_ID));
        $io->writeln(sprintf(
            "SELECT id, email, state FROM \"user\" WHERE id IN ('%s', '%s');",
            self::RETIRE_ID,
            self::KEEP_ID,
        ));

        if ($errors !== []) {
            foreach ($errors as $error) {
                $io->error($error);
            }

            return Command::FAILURE;
        }

        if (!$apply) {
            $io->success('Checks passed. No data changed. Re-run with --apply to disable and rename the duplicate.');

            return Command::SUCCESS;
        }

        $retire->setEmail(self::NEW_EMAIL);
        $retire->setState(BaseDBO::BASE_STATE['DISABLED']);
        $this->em->flush();
        $this->refreshTokenRepository->deleteAllForUser(self::RETIRE_ID);

        $this->em->refresh($retire);
        $this->em->refresh($keep);

        if ($retire->getEmail() !== self::NEW_EMAIL || $retire->getState() !== BaseDBO::BASE_STATE['DISABLED']) {
            $io->error('Retire account was not updated as expected.');

            return Command::FAILURE;
        }
        if ($keep->getEmail() !== self::KEEP_EMAIL) {
            $io->error('Keep account email changed unexpectedly.');

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Disabled %s and renamed it to %s. Kept %s.',
            self::RETIRE_ID,
            self::NEW_EMAIL,
            self::KEEP_EMAIL,
        ));

        return Command::SUCCESS;
    }
}
