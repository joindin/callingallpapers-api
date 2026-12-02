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

namespace Callingallpapers\Api\Error;

use Callingallpapers\Api\Problem\Problem;
use Callingallpapers\Api\Settings;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Views\Twig;

/**
 * Renders a problem in the format the client asked for:
 * HTML for text/html, text/plain for RSS and calendar requests,
 * otherwise application/problem+json (RFC 9457).
 */
#[OA\Schema(
    schema: 'Problem',
    description: 'Problem details (RFC 9457)',
    required: ['type', 'title', 'status', 'detail', 'instance'],
    properties: [
        new OA\Property(
            property: 'type',
            description: 'Page that explains the problem type',
            type: 'string',
            format: 'uri',
            example: 'https://api.callingallpapers.com/problems/'
                . 'cfp-not-found',
        ),
        new OA\Property(property: 'title', type: 'string'),
        new OA\Property(property: 'status', type: 'integer'),
        new OA\Property(property: 'detail', type: 'string'),
        new OA\Property(
            property: 'instance',
            description: 'Request ID, same as the X-Request-Id header',
            type: 'string',
            example: 'urn:uuid:0c4b2c1e-2f4e-4a8b-9c1d-5d2a6b7c8e9f',
        ),
    ],
    type: 'object',
)]
#[OA\Response(
    response: 'CfpNotFound',
    description: 'cfp-not-found: no CfP matches the request.',
    content: [
        new OA\MediaType(
            mediaType: 'application/problem+json',
            schema: new OA\Schema(ref: '#/components/schemas/Problem'),
        ),
    ],
)]
#[OA\Response(
    response: 'Unauthorized',
    description: 'unauthorized: no or unknown Bearer token.',
    headers: [
        new OA\Header(
            header: 'WWW-Authenticate',
            schema: new OA\Schema(type: 'string'),
        ),
    ],
    content: [
        new OA\MediaType(
            mediaType: 'application/problem+json',
            schema: new OA\Schema(ref: '#/components/schemas/Problem'),
        ),
    ],
)]
#[OA\Response(
    response: 'CreateBadRequest',
    description: 'missing-fields, invalid-field, cfp-exists or '
        . 'event-uri-unreachable.',
    content: [
        new OA\MediaType(
            mediaType: 'application/problem+json',
            schema: new OA\Schema(ref: '#/components/schemas/Problem'),
        ),
    ],
)]
#[OA\Response(
    response: 'UpdateBadRequest',
    description: 'missing-fields, invalid-field or event-uri-unreachable.',
    content: [
        new OA\MediaType(
            mediaType: 'application/problem+json',
            schema: new OA\Schema(ref: '#/components/schemas/Problem'),
        ),
    ],
)]
#[OA\Response(
    response: 'InternalError',
    description: 'internal-error: something went wrong on the server.',
    content: [
        new OA\MediaType(
            mediaType: 'application/problem+json',
            schema: new OA\Schema(ref: '#/components/schemas/Problem'),
        ),
    ],
)]
final readonly class ProblemRenderer
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Twig $twig,
        private Settings $settings,
    ) {
    }

    public function render(
        ServerRequestInterface $request,
        Problem $problem,
        string $requestId
    ): ResponseInterface {
        $response = $this->responseFactory
            ->createResponse($problem->status());
        foreach ($problem->headers() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        $data = [
            'type'     => $this->settings->publicUrl . '/problems/'
                . $problem->type(),
            'title'    => $problem->title(),
            'status'   => $problem->status(),
            'detail'   => $problem->detail(),
            'instance' => 'urn:uuid:' . $requestId,
        ];

        $accept = $request->getHeader('Accept')[0] ?? '';

        return match (true) {
            str_contains($accept, 'text/html') => $this->twig->render(
                $response->withHeader(
                    'Content-Type',
                    'text/html; charset=utf-8'
                ),
                'error.twig',
                $data
            ),
            str_contains($accept, 'text/calendar'),
            str_contains($accept, 'application/rss+xml') => self::text(
                $response,
                $data
            ),
            default => self::json($response, $data),
        };
    }

    /**
     * @param array{type: string, detail: string, instance: string} $data
     */
    private static function text(
        ResponseInterface $response,
        array $data
    ): ResponseInterface {
        $response->getBody()->write(implode("\n", [
            $response->getStatusCode() . ' ' . $response->getReasonPhrase(),
            $data['detail'],
            'Type: ' . $data['type'],
            'Request ID: ' . $data['instance'],
        ]) . "\n");

        return $response->withHeader('Content-Type', 'text/plain');
    }

    /**
     * @param array<string, string|int> $data
     */
    private static function json(
        ResponseInterface $response,
        array $data
    ): ResponseInterface {
        $response->getBody()->write(json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        ));

        return $response->withHeader(
            'Content-Type',
            'application/problem+json'
        );
    }
}
