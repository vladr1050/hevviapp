<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class LoginAttemptLimiter
{
    public function __construct(
        private readonly RateLimiterFactory $loginApiLimiter,
    ) {
    }

    public function isBlocked(Request $request, string $login): bool
    {
        return $this->limiter($request, $login)->consume(0)->getRemainingTokens() < 1;
    }

    public function hit(Request $request, string $login): void
    {
        $this->limiter($request, $login)->consume(1);
    }

    private function limiter(Request $request, string $login): \Symfony\Component\RateLimiter\LimiterInterface
    {
        $key = strtolower($request->getClientIp() ?? 'unknown') . '|' . mb_strtolower(trim($login));

        return $this->loginApiLimiter->create($key);
    }
}
