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

use Callingallpapers\Api\PersistenceLayer\CfpPersistenceLayer;
use Callingallpapers\Api\Problem\InvalidField;
use Callingallpapers\Api\Service\CfpFactory;
use Callingallpapers\Api\Settings;
use GuzzleHttp\ClientInterface;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class UpdateCfpAction
{
    public function __construct(
        private CfpPersistenceLayer $cfps,
        private CfpFactory $factory,
        private ClientInterface $client,
        private Settings $settings,
    ) {
    }

    /**
     * @param array{hash: string} $args
     */
    #[OA\Put(
        path: '/v1/cfp/{hash}',
        operationId: 'updateCfp',
        summary: 'Update a CfP; tags and sources are merged',
        security: [['bearer' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(ref: '#/components/schemas/CfpInput'),
                ),
                new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(ref: '#/components/schemas/CfpInput'),
                ),
            ],
        ),
        parameters: [
            new OA\PathParameter(
                name: 'hash',
                description: 'SHA-1 of the event URI',
                required: true,
                schema: new OA\Schema(type: 'string'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Updated',
                headers: [
                    new OA\Header(
                        header: 'Location',
                        description: 'URI of the CfP',
                        schema: new OA\Schema(type: 'string', format: 'uri'),
                    ),
                ],
            ),
            new OA\Response(
                ref: '#/components/responses/UpdateBadRequest',
                response: 400,
            ),
            new OA\Response(
                ref: '#/components/responses/Unauthorized',
                response: 401,
            ),
            new OA\Response(
                ref: '#/components/responses/CfpNotFound',
                response: 404,
            ),
            new OA\Response(
                ref: '#/components/responses/InternalError',
                response: 'default',
            ),
        ],
    )]
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $params = $request->getParsedBody();
        if (! is_array($params)) {
            throw InvalidField::bodyNotAnArray();
        }

        $cfp = $this->factory->createCfp($params, $this->client);
        $hash = $this->cfps->update($cfp, $args['hash']);

        $uri = $this->settings->publicUrl . '/v1/cfp/' . $hash;

        return $response
            ->withHeader('Location', $uri)
            ->withStatus(204);
    }
}
