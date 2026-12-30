<?php

namespace App\Command;

use App\Entity\OrderAttachment;
use App\Repository\OrderAttachmentRepository;
use App\Service\OrderAttachmentStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:attachments:move-out-of-public',
    description: 'Move order attachments from public/uploads/orders to var/storage/uploads/orders.',
)]
final class MoveOrderAttachmentsCommand extends Command
{
    public function __construct(
        private readonly OrderAttachmentRepository $attachmentRepository,
        private readonly OrderAttachmentStorage $storage,
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report planned moves without changing files.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $moved = 0;
        $missing = 0;

        $targetDir = $this->storage->getStorageDir() . '/' . OrderAttachmentStorage::RELATIVE_DIR;
        if (!$dryRun && !is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            $io->error('Cannot create ' . $targetDir);

            return Command::FAILURE;
        }

        $publicOrders = $this->publicDir . '/uploads/orders';
        if (!$dryRun && is_dir($publicOrders)) {
            $backupDir = $this->storage->getStorageDir() . '/backups/uploads-orders-' . date('Ymd-His');
            if (!$this->copyDirectory($publicOrders, $backupDir)) {
                $io->error('Cannot back up ' . $publicOrders . ' to ' . $backupDir);

                return Command::FAILURE;
            }
            $io->writeln('Backup: ' . $backupDir);
        }

        /** @var list<OrderAttachment> $attachments */
        $attachments = $this->attachmentRepository->findAll();
        foreach ($attachments as $attachment) {
            $current = $attachment->getFilePath();
            if (!str_starts_with($current, 'uploads/orders/')) {
                continue;
            }

            $filename = basename($current);
            $source = $this->publicDir . '/' . $current;
            $destination = $this->storage->absolutePathForNewFile($filename);

            if (!is_file($source) && !is_file($destination)) {
                ++$missing;
                $io->warning(sprintf('Missing file for salt %s (%s)', $attachment->getSalt(), $current));
                continue;
            }

            $io->writeln(sprintf('%s -> %s', $current, $this->storage->relativePathForNewFile($filename)));
            if ($dryRun) {
                ++$moved;
                continue;
            }

            if (is_file($source) && !is_file($destination)) {
                if (!rename($source, $destination)) {
                    $io->error('Failed to move ' . $source);

                    return Command::FAILURE;
                }
            } elseif (is_file($source) && is_file($destination)) {
                unlink($source);
            }

            $attachment->setFilePath($this->storage->relativePathForNewFile($filename));
            ++$moved;
        }

        if (!$dryRun) {
            $this->em->flush();
        }

        if ($missing > 0) {
            $io->warning(sprintf(
                'Moved %d attachment(s). %d file(s) are missing; their database paths were left unchanged.',
                $moved,
                $missing,
            ));

            return Command::SUCCESS;
        }

        $io->success(sprintf('Processed %d attachment(s), missing 0.', $moved));

        return Command::SUCCESS;
    }

    private function copyDirectory(string $source, string $destination): bool
    {
        if (!is_dir($destination) && !mkdir($destination, 0755, true) && !is_dir($destination)) {
            return false;
        }

        $items = scandir($source);
        if ($items === false) {
            return false;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $from = $source . '/' . $item;
            $to = $destination . '/' . $item;
            if (is_dir($from)) {
                if (!$this->copyDirectory($from, $to)) {
                    return false;
                }
                continue;
            }
            if (!copy($from, $to)) {
                return false;
            }
        }

        return true;
    }
}
