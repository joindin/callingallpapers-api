<?php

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
    public function getNeedsNoToken(): void
    {
        $response = $this->middleware->process(
            new ServerRequestFactory()->createServerRequest('GET', '/'),
            $this->handler
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertNotNull($this->handler->request);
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
