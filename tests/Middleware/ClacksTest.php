<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Middleware;

use Callingallpapers\Api\Middleware\Clacks;
use CallingallpapersTest\Api\Support\RequestHandlerStub;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ClacksTest extends TestCase
{
    #[Test]
    public function addsTheClacksHeader(): void
    {
        $response = new Clacks()->process(
            new ServerRequestFactory()->createServerRequest('GET', '/'),
            new RequestHandlerStub()
        );

        self::assertSame(
            'GNU Terry Pratchett',
            $response->getHeaderLine('X-Clacks-Overhead')
        );
    }
}
