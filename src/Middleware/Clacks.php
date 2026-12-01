<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adds "X-Clacks-Overhead: GNU Terry Pratchett", see
 * http://www.gnuterrypratchett.com
 */
final class Clacks implements MiddlewareInterface
{
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        return $handler->handle($request)
            ->withAddedHeader('X-Clacks-Overhead', 'GNU Terry Pratchett');
    }
}
