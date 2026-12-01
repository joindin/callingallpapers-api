<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Ramsey\Uuid\Uuid;

/**
 * Gives every request a new UUID (v4), as request attribute "request_id"
 * and as response header X-Request-Id. Incoming IDs are ignored.
 */
final class RequestId implements MiddlewareInterface
{
    public const string ATTRIBUTE = 'request_id';

    public const string HEADER = 'X-Request-Id';

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $id = Uuid::uuid4()->toString();

        return $handler
            ->handle($request->withAttribute(self::ATTRIBUTE, $id))
            ->withHeader(self::HEADER, $id);
    }
}
