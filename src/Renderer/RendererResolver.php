<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Renderer;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Picks the output format from the first Accept header. Default is JSON.
 */
final readonly class RendererResolver
{
    public function __construct(
        private JsonRenderer $json,
        private IcalendarRenderer $icalendar,
        private RssRenderer $rss,
        private TwigRenderer $html,
    ) {
    }

    public function forRequest(
        ServerRequestInterface $request
    ): RendererInterface {
        $accept = $request->getHeader('Accept')[0] ?? '';

        return match (true) {
            str_contains($accept, 'text/calendar') => $this->icalendar,
            str_contains($accept, 'application/rss+xml') => $this->rss,
            str_contains($accept, 'text/html') => $this->html,
            default => $this->json,
        };
    }
}
