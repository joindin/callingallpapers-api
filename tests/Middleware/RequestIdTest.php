<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Middleware;

use Callingallpapers\Api\Middleware\RequestId;
use CallingallpapersTest\Api\Support\RequestHandlerStub;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

final class RequestIdTest extends TestCase
{
    private const string UUID4
        = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-'
        . '[0-9a-f]{12}$/';

    #[Test]
    public function addsTheSameIdToRequestAndResponse(): void
    {
        $handler = new RequestHandlerStub();

        $response = new RequestId()->process(
            new ServerRequestFactory()->createServerRequest('GET', '/'),
            $handler
        );

        $id = $response->getHeaderLine('X-Request-Id');
        self::assertMatchesRegularExpression(self::UUID4, $id);
        self::assertSame(
            $id,
            $handler->request?->getAttribute('request_id')
        );
    }

    #[Test]
    public function ignoresAnIncomingId(): void
    {
        $response = new RequestId()->process(
            new ServerRequestFactory()
                ->createServerRequest('GET', '/')
                ->withHeader('X-Request-Id', 'from-proxy'),
            new RequestHandlerStub()
        );

        self::assertNotSame(
            'from-proxy',
            $response->getHeaderLine('X-Request-Id')
        );
    }
}
