<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Marketing\MarketingPages;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * One hop to the canonical public URL: strip a trailing slash and send
 * unprefixed Latvian slugs to /lv/..., always on https://www.hevvi.app in production.
 */
final class CanonicalPublicUrlSubscriber implements EventSubscriberInterface
{
    /** @var array<string, string> */
    private const array LEGACY_LV = [
        'paletu-piegade' => '/lv/paletu-piegade',
        'palesu-parvadajumi' => '/lv/palesu-parvadajumi',
        'kravu-piegade-latvija' => '/lv/kravu-piegade-latvija',
        'nestandarta-kravu-piegade' => '/lv/nestandarta-kravu-piegade',
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 40],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!\in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return;
        }

        $path = $request->getPathInfo();
        if ($path === '' || $path === '/') {
            return;
        }

        $trimmed = rtrim($path, '/') ?: '/';
        $legacySlug = ltrim($trimmed, '/');
        $targetPath = null;

        if (!str_contains($legacySlug, '/') && isset(self::LEGACY_LV[$legacySlug])) {
            $targetPath = self::LEGACY_LV[$legacySlug];
        } elseif (str_ends_with($path, '/')) {
            $targetPath = $trimmed;
        }

        if ($targetPath === null || $targetPath === $path) {
            return;
        }

        $query = $request->getQueryString();
        $location = $this->origin($request) . $targetPath . ($query ? '?' . $query : '');
        $event->setResponse(new RedirectResponse($location, RedirectResponse::HTTP_MOVED_PERMANENTLY));
    }

    private function origin(\Symfony\Component\HttpFoundation\Request $request): string
    {
        $host = strtolower($request->getHost());
        if ($host === 'hevvi.app' || $host === 'www.hevvi.app') {
            return MarketingPages::CANONICAL_ORIGIN;
        }

        return $request->getSchemeAndHttpHost();
    }
}
