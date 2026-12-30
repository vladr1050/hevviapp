<?php

namespace App\Security;

/**
 * Picks one account for a case-insensitive email lookup.
 * If several rows differ only by case, only an exact email match is accepted.
 */
final class CaseInsensitiveEmailLookup
{
    /**
     * @template T of object
     *
     * @param list<T>             $matches
     * @param callable(T): ?string $emailOf
     *
     * @return T|null
     */
    public static function pick(array $matches, string $submitted, callable $emailOf): ?object
    {
        if ($matches === []) {
            return null;
        }

        if (\count($matches) === 1) {
            return $matches[0];
        }

        $exact = trim($submitted);
        foreach ($matches as $match) {
            if ($emailOf($match) === $exact) {
                return $match;
            }
        }

        return null;
    }
}
