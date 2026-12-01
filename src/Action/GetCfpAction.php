<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\PersistenceLayer\CfpPersistenceLayer;
use Callingallpapers\Api\Renderer\RendererResolver;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class GetCfpAction
{
    public function __construct(
        private CfpPersistenceLayer $cfps,
        private RendererResolver $renderers,
    ) {
    }

    /**
     * @param array{hash: string} $args
     */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->renderers->forRequest($request)
            ->render($response, $this->cfps->select($args['hash']));
    }
}
