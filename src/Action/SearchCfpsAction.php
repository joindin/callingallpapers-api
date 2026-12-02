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
use Callingallpapers\Api\Renderer\RendererResolver;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SearchCfpsAction
{
    public function __construct(
        private CfpPersistenceLayer $cfps,
        private RendererResolver $renderers,
    ) {
    }

    #[OA\Get(
        path: '/v1/search',
        operationId: 'searchCfps',
        summary: 'Search CfPs, soonest deadline first',
        parameters: [
            new OA\QueryParameter(
                name: 'name',
                description: 'Exact name',
                schema: new OA\Schema(type: 'string'),
            ),
            new OA\QueryParameter(
                name: 'tags',
                description: 'Exact, comma-separated tag list',
                schema: new OA\Schema(type: 'string'),
            ),
            new OA\QueryParameter(
                name: 'latitude',
                schema: new OA\Schema(type: 'number'),
            ),
            new OA\QueryParameter(
                name: 'longitude',
                schema: new OA\Schema(type: 'number'),
            ),
            new OA\QueryParameter(
                name: 'date_cfp_start',
                description: 'Date to compare with; several values as '
                    . 'date_cfp_start[]=…&date_cfp_start[]=…',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(type: 'string'),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                    ),
                ]),
            ),
            new OA\QueryParameter(
                name: 'date_cfp_start_compare',
                description: 'Comparison for date_cfp_start, same order '
                    . 'as the values; default =',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(
                        type: 'string',
                        enum: ['=', '<', '>', '<>'],
                    ),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(
                            type: 'string',
                            enum: ['=', '<', '>', '<>'],
                        ),
                    ),
                ]),
            ),
            new OA\QueryParameter(
                name: 'date_cfp_end',
                description: 'Date to compare with; several values as '
                    . 'date_cfp_end[]=…&date_cfp_end[]=…',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(type: 'string'),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                    ),
                ]),
            ),
            new OA\QueryParameter(
                name: 'date_cfp_end_compare',
                description: 'Comparison for date_cfp_end, same order '
                    . 'as the values; default =',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(
                        type: 'string',
                        enum: ['=', '<', '>', '<>'],
                    ),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(
                            type: 'string',
                            enum: ['=', '<', '>', '<>'],
                        ),
                    ),
                ]),
            ),
            new OA\QueryParameter(
                name: 'date_event_start',
                description: 'Date to compare with; several values as '
                    . 'date_event_start[]=…&date_event_start[]=…',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(type: 'string'),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                    ),
                ]),
            ),
            new OA\QueryParameter(
                name: 'date_event_start_compare',
                description: 'Comparison for date_event_start, same order '
                    . 'as the values; default =',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(
                        type: 'string',
                        enum: ['=', '<', '>', '<>'],
                    ),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(
                            type: 'string',
                            enum: ['=', '<', '>', '<>'],
                        ),
                    ),
                ]),
            ),
            new OA\QueryParameter(
                name: 'date_event_end',
                description: 'Date to compare with; several values as '
                    . 'date_event_end[]=…&date_event_end[]=…',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(type: 'string'),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                    ),
                ]),
            ),
            new OA\QueryParameter(
                name: 'date_event_end_compare',
                description: 'Comparison for date_event_end, same order '
                    . 'as the values; default =',
                schema: new OA\Schema(oneOf: [
                    new OA\Schema(
                        type: 'string',
                        enum: ['=', '<', '>', '<>'],
                    ),
                    new OA\Schema(
                        type: 'array',
                        items: new OA\Items(
                            type: 'string',
                            enum: ['=', '<', '>', '<>'],
                        ),
                    ),
                ]),
            ),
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
                description: 'Matching CfPs',
                content: [
                    new OA\MediaType(
                        mediaType: 'application/json',
                        schema: new OA\Schema(
                            ref: '#/components/schemas/CfpList',
                        ),
                    ),
                    new OA\MediaType(
                        mediaType: 'application/rss+xml',
                        schema: new OA\Schema(type: 'string'),
                    ),
                    new OA\MediaType(
                        mediaType: 'text/calendar',
                        schema: new OA\Schema(type: 'string'),
                    ),
                    new OA\MediaType(
                        mediaType: 'text/html',
                        schema: new OA\Schema(type: 'string'),
                    ),
                ],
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
        ResponseInterface $response
    ): ResponseInterface {
        return $this->renderers->forRequest($request)->render(
            $response,
            $this->cfps->search($request->getQueryParams())
        );
    }
}
