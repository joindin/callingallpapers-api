<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Middleware;

use Callingallpapers\Api\Middleware\CORS;
use CallingallpapersTest\Api\Support\RequestHandlerStub;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Factory\ServerRequestFactory;

final class CORSTest extends TestCase
{
    private static function process(string $origin): ResponseInterface
    {
        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/');
        if ($origin !== '') {
            $request = $request->withHeader('Origin', $origin);
        }

        return new CORS()->process($request, new RequestHandlerStub());
    }

    #[Test]
    public function allowsTheOriginOfTheRequest(): void
    {
        $response = self::process('https://callingallpapers.com');

        self::assertSame(
            'https://callingallpapers.com',
            $response->getHeaderLine('Access-Control-Allow-Origin')
        );
        self::assertSame(
            'X-Request-Id, Location',
            $response->getHeaderLine('Access-Control-Expose-Headers')
        );
        self::assertSame('Origin', $response->getHeaderLine('Vary'));
    }

    #[Test]
    public function sendsNoCorsHeadersWithoutOrigin(): void
    {
        $response = self::process('');

        self::assertFalse(
            $response->hasHeader('Access-Control-Allow-Origin')
        );
        self::assertFalse(
            $response->hasHeader('Access-Control-Expose-Headers')
        );
        self::assertSame('Origin', $response->getHeaderLine('Vary'));
    }
}
