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

use Callingallpapers\Api\Settings;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Entry point. JSON clients get a HAL document with links to all
 * endpoints. Browsers, feed readers and calendar apps are redirected to
 * the list of open CfPs; the query string (e.g. ?type=rss) is kept.
 */
#[OA\Schema(
    schema: 'HalLink',
    required: ['href'],
    properties: [
        new OA\Property(
            property: 'href',
            description: 'URI, or URI template when templated is true',
            type: 'string',
        ),
        new OA\Property(property: 'templated', type: 'boolean'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'Index',
    required: ['_links'],
    properties: [
        new OA\Property(
            property: '_links',
            required: [
                'self', 'cfps', 'cfp', 'search', 'calendar', 'rss',
                'problems',
            ],
            properties: [
                new OA\Property(
                    property: 'self',
                    ref: '#/components/schemas/HalLink',
                ),
                new OA\Property(
                    property: 'cfps',
                    ref: '#/components/schemas/HalLink',
                ),
                new OA\Property(
                    property: 'cfp',
                    ref: '#/components/schemas/HalLink',
                ),
                new OA\Property(
                    property: 'search',
                    ref: '#/components/schemas/HalLink',
                ),
                new OA\Property(
                    property: 'calendar',
                    ref: '#/components/schemas/HalLink',
                ),
                new OA\Property(
                    property: 'rss',
                    ref: '#/components/schemas/HalLink',
                ),
                new OA\Property(
                    property: 'problems',
                    ref: '#/components/schemas/HalLink',
                ),
            ],
            type: 'object',
        ),
    ],
    type: 'object',
)]
final readonly class IndexAction
{
    private const array REDIRECTED = [
        'text/html',
        'application/rss+xml',
        'text/calendar',
    ];

    public function __construct(private Settings $settings)
    {
    }

    #[OA\Get(
        path: '/',
        operationId: 'index',
        summary: 'Links to all endpoints',
        parameters: [
            new OA\QueryParameter(
                name: 'type',
                description: 'Output format instead of the Accept header',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['rss', 'calendar'],
                ),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'HAL document (JSON clients)',
                content: [
                    new OA\MediaType(
                        mediaType: 'application/hal+json',
                        schema: new OA\Schema(
                            ref: '#/components/schemas/Index',
                        ),
                    ),
                ],
            ),
            new OA\Response(
                response: 302,
                description: 'HTML, RSS and calendar clients: redirect to '
                    . '/v1/cfp, query string kept',
                headers: [
                    new OA\Header(
                        header: 'Location',
                        schema: new OA\Schema(type: 'string', format: 'uri'),
                    ),
                ],
            ),
            new OA\Response(
                ref: '#/components/responses/InternalError',
                response: 'default',
            ),
        ],
    )]
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $base = $this->settings->publicUrl;
        $accept = $request->getHeader('Accept')[0] ?? '';

        foreach (self::REDIRECTED as $type) {
            if (str_contains($accept, $type)) {
                $query = $request->getUri()->getQuery();
                $location = $base . '/v1/cfp'
                    . ($query === '' ? '' : '?' . $query);

                return $response
                    ->withHeader('Location', $location)
                    ->withStatus(302);
            }
        }

        $response->getBody()->write(json_encode([
            '_links' => [
                'self'     => ['href' => $base . '/'],
                'cfps'     => ['href' => $base . '/v1/cfp'],
                'cfp'      => [
                    'href' => $base . '/v1/cfp/{hash}',
                    'templated' => true,
                ],
                'search'   => ['href' => $base . '/v1/search'],
                'calendar' => ['href' => $base . '/v1/cfp?type=calendar'],
                'rss'      => ['href' => $base . '/v1/cfp?type=rss'],
                'problems' => [
                    'href' => $base . '/problems/{name}',
                    'templated' => true,
                ],
            ],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $response->withHeader('Content-Type', 'application/hal+json');
    }
}
