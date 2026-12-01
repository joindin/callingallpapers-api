<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Support;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;

/**
 * Returns an empty 200 response and keeps the request it got.
 */
final class RequestHandlerStub implements RequestHandlerInterface
{
    public ?ServerRequestInterface $request = null;

    public function handle(
        ServerRequestInterface $request
    ): ResponseInterface {
        $this->request = $request;

        return new ResponseFactory()->createResponse();
    }
}
