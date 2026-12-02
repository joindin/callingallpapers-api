<?php
/**
 * Copyright (c) The callingallpapers.com Developer Team
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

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
