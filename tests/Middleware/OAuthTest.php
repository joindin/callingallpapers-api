<?php
/**
 * Copyright (c) The callingallpapers.com Developer Team
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

declare(strict_types=1);

namespace CallingallpapersTest\Api\Middleware;

use Callingallpapers\Api\Middleware\OAuth;
use Callingallpapers\Api\PersistenceLayer\UserPersistenceLayer;
use Callingallpapers\Api\Problem\Unauthorized;
use CallingallpapersTest\Api\Support\RequestHandlerStub;
use CallingallpapersTest\Api\Support\TestDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

final class OAuthTest extends TestCase
{
    private OAuth $middleware;

    private RequestHandlerStub $handler;

    protected function setUp(): void
    {
        $this->middleware = new OAuth(
            new UserPersistenceLayer(TestDatabase::create())
        );
        $this->handler = new RequestHandlerStub();
    }

    #[Test]
    #[DataProvider('provideReadMethods')]
    public function readingNeedsNoToken(string $method): void
    {
        $response = $this->middleware->process(
            new ServerRequestFactory()->createServerRequest($method, '/'),
            $this->handler
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertNotNull($this->handler->request);
    }

    /**
     * @return list<array{string}>
     */
    public static function provideReadMethods(): array
    {
        return [['GET'], ['HEAD']];
    }

    #[Test]
    #[DataProvider('provideMissingTokens')]
    public function rejectsRequestsWithoutToken(string $header): void
    {
        $request = new ServerRequestFactory()
            ->createServerRequest('POST', '/');
        if ($header !== '') {
            $request = $request->withHeader('Authorization', $header);
        }

        try {
            $this->middleware->process($request, $this->handler);
            self::fail('Expected Unauthorized');
        } catch (Unauthorized $problem) {
            self::assertSame(
                ['WWW-Authenticate' => 'Bearer realm="callingallpapers"'],
                $problem->headers()
            );
        }
        self::assertNull($this->handler->request);
    }

    /**
     * @return list<array{string}>
     */
    public static function provideMissingTokens(): array
    {
        return [[''], ['Bearer'], ['Bearer ']];
    }

    #[Test]
    public function rejectsUnknownTokens(): void
    {
        try {
            $this->middleware->process(
                new ServerRequestFactory()
                    ->createServerRequest('PUT', '/')
                    ->withHeader('Authorization', 'Bearer wrong'),
                $this->handler
            );
            self::fail('Expected Unauthorized');
        } catch (Unauthorized $problem) {
            self::assertSame(
                ['WWW-Authenticate' => 'Bearer realm="callingallpapers", '
                    . 'error="invalid_token", '
                    . 'error_description="Invalid Access-Token provided"'],
                $problem->headers()
            );
        }
    }

    #[Test]
    public function passesTheUserOnWithAValidToken(): void
    {
        $response = $this->middleware->process(
            new ServerRequestFactory()
                ->createServerRequest('DELETE', '/')
                ->withHeader(
                    'Authorization',
                    'Bearer ' . TestDatabase::TOKEN
                ),
            $this->handler
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            'tester',
            $this->handler->request?->getAttribute('user')
        );
    }
}
