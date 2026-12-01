<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\PersistenceLayer\CfpPersistenceLayer;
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
