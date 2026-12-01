<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\PersistenceLayer\CfpPersistenceLayer;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class DeleteCfpAction
{
    public function __construct(private CfpPersistenceLayer $cfps)
    {
    }

    /**
     * @param array{hash: string} $args
     */
    #[OA\Delete(
        path: '/v1/cfp/{hash}',
        operationId: 'deleteCfp',
        summary: 'Delete a CfP',
        security: [['bearer' => []]],
        parameters: [
            new OA\PathParameter(
                name: 'hash',
                description: 'SHA-1 of the event URI',
                required: true,
                schema: new OA\Schema(type: 'string'),
            ),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Deleted'),
            new OA\Response(
                ref: '#/components/responses/Unauthorized',
                response: 401,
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
        $this->cfps->delete($args['hash']);

        return $response
            ->withHeader('Content-Length', '0')
            ->withStatus(204);
    }
}
