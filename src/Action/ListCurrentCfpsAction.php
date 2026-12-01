<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\PersistenceLayer\CfpPersistenceLayer;
use Callingallpapers\Api\Renderer\RendererResolver;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ListCurrentCfpsAction
{
    public function __construct(
        private CfpPersistenceLayer $cfps,
        private RendererResolver $renderers,
    ) {
    }

    #[OA\Get(
        path: '/v1/cfp',
        operationId: 'listCfps',
        summary: 'Open CfPs, soonest deadline first',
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
                description: 'Open CfPs',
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
        return $this->renderers->forRequest($request)
            ->render($response, $this->cfps->getCurrent());
    }
}
