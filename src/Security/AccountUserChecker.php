<?php

namespace App\Security;

use App\Entity\BaseDBO;
use App\Entity\Carrier;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class AccountUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        $this->assertEnabled($user);
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        $this->assertEnabled($user);
    }

    private function assertEnabled(UserInterface $user): void
    {
        if (!$user instanceof User && !$user instanceof Carrier) {
            return;
        }

        if (((int) $user->getState() & BaseDBO::BASE_STATE['ENABLED']) !== BaseDBO::BASE_STATE['ENABLED']) {
            throw new CustomUserMessageAccountStatusException('Account is disabled.');
        }
    }
}
