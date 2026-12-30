<?php

namespace App\EventListener;

use App\Entity\BaseDBO;
use App\Entity\Carrier;
use App\Entity\User;
use App\Repository\RefreshTokenRepository;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;

#[AsDoctrineListener(event: Events::postUpdate)]
final class AccountDisableListener
{
    public function __construct(
        private readonly RefreshTokenRepository $refreshTokenRepository,
    ) {
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof User && !$entity instanceof Carrier) {
            return;
        }

        $changeSet = $args->getObjectManager()->getUnitOfWork()->getEntityChangeSet($entity);
        if (!isset($changeSet['state'])) {
            return;
        }

        $oldState = (int) $changeSet['state'][0];
        $newState = (int) $changeSet['state'][1];
        $enabled = BaseDBO::BASE_STATE['ENABLED'];

        if (($oldState & $enabled) === $enabled && ($newState & $enabled) !== $enabled) {
            if ($entity instanceof User) {
                $this->refreshTokenRepository->deleteAllForUser((string) $entity->getId());
            } else {
                $this->refreshTokenRepository->deleteAllForCarrier((string) $entity->getId());
            }
        }
    }
}
