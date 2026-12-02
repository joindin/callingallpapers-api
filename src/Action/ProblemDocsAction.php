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

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\Problem\RouteNotFound;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Views\Twig;

/**
 * Documentation page for a problem type, the target of the "type" URI.
 */
final readonly class ProblemDocsAction
{
    private const array TYPES = [
        'route-not-found',
        'method-not-allowed',
        'unauthorized',
        'cfp-not-found',
        'cfp-exists',
        'missing-fields',
        'invalid-field',
        'event-uri-unreachable',
        'internal-error',
    ];

    public function __construct(private Twig $twig)
    {
    }

    /**
     * @param array{name: string} $args
     */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        if (! in_array($args['name'], self::TYPES, true)) {
            throw RouteNotFound::forRequest();
        }

        return $this->twig->render(
            $response->withHeader('Content-Type', 'text/html; charset=utf-8'),
            'problems/' . $args['name'] . '.twig'
        );
    }
}
