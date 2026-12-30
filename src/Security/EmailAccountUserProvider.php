<?php

namespace App\Security;

use App\Entity\Carrier;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Loads portal users and carriers by email, ignoring case.
 *
 * @implements UserProviderInterface<UserInterface>
 */
final class EmailAccountUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->findByEmail(User::class, $identifier);
        if ($user instanceof User) {
            return $user;
        }

        $carrier = $this->findByEmail(Carrier::class, $identifier);
        if ($carrier instanceof Carrier) {
            return $carrier;
        }

        throw new UserNotFoundException(sprintf('User "%s" was not found.', $identifier));
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User && !$user instanceof Carrier) {
            throw new UnsupportedUserException(sprintf('Unsupported user class "%s".', $user::class));
        }

        $reloaded = $this->em->find($user::class, $user->getId());
        if (!$reloaded instanceof UserInterface) {
            throw new UserNotFoundException('User could not be reloaded.');
        }

        return $reloaded;
    }

    public function supportsClass(string $class): bool
    {
        return $class === User::class || $class === Carrier::class || is_subclass_of($class, User::class) || is_subclass_of($class, Carrier::class);
    }

    /**
     * @param class-string<User|Carrier> $class
     */
    private function findByEmail(string $class, string $email): ?object
    {
        /** @var list<User|Carrier> $matches */
        $matches = $this->em->createQueryBuilder()
            ->select('account')
            ->from($class, 'account')
            ->where('LOWER(account.email) = :email')
            ->setParameter('email', mb_strtolower(trim($email)))
            ->getQuery()
            ->getResult();

        $picked = CaseInsensitiveEmailLookup::pick(
            $matches,
            $email,
            static fn (User|Carrier $account): ?string => $account->getEmail(),
        );

        return $picked;
    }
}
