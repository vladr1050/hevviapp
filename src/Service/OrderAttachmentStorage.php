<?php

namespace App\Service;

use App\Entity\OrderAttachment;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Order attachments live outside the web root. Legacy rows may still point at public/uploads/orders.
 */
final class OrderAttachmentStorage
{
    public const RELATIVE_DIR = 'orders';

    public function __construct(
        #[Autowire('%kernel.project_dir%/var/storage/uploads')]
        private readonly string $storageDir,
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
    }

    public function getStorageDir(): string
    {
        return $this->storageDir;
    }

    public function absolutePathForNewFile(string $filename): string
    {
        return $this->storageDir . '/' . self::RELATIVE_DIR . '/' . $filename;
    }

    public function relativePathForNewFile(string $filename): string
    {
        return self::RELATIVE_DIR . '/' . $filename;
    }

    public function resolveReadablePath(OrderAttachment $attachment): ?string
    {
        $relative = $attachment->getFilePath();
        if ($relative === '' || str_contains($relative, '..')) {
            return null;
        }

        $candidates = [
            $this->storageDir . '/' . ltrim($relative, '/'),
            $this->publicDir . '/' . ltrim($relative, '/'),
        ];

        if (str_starts_with($relative, 'uploads/orders/')) {
            $candidates[] = $this->storageDir . '/orders/' . basename($relative);
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
