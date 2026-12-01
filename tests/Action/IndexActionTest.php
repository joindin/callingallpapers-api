<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Action;

use Callingallpapers\Api\Action\IndexAction;
use Callingallpapers\Api\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class IndexActionTest extends TestCase
{
    private static function call(
        string $uri,
        string $accept = ''
    ): ResponseInterface {
        $request = new ServerRequestFactory()
            ->createServerRequest('GET', $uri);
        if ($accept !== '') {
            $request = $request->withHeader('Accept', $accept);
        }

        return new IndexAction(
            Settings::fromEnvironment(['PUBLIC_URL' => 'https://api.test'])
        )($request, new ResponseFactory()->createResponse());
    }

    #[Test]
    public function returnsHalLinksForJsonClients(): void
    {
        $response = self::call('/', 'application/json');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            'application/hal+json',
            $response->getHeaderLine('Content-Type')
        );
        self::assertSame([
            '_links' => [
                'self'     => ['href' => 'https://api.test/'],
                'cfps'     => ['href' => 'https://api.test/v1/cfp'],
                'cfp'      => [
                    'href' => 'https://api.test/v1/cfp/{hash}',
                    'templated' => true,
                ],
                'search'   => ['href' => 'https://api.test/v1/search'],
                'calendar' => [
                    'href' => 'https://api.test/v1/cfp?type=calendar',
                ],
                'rss'      => ['href' => 'https://api.test/v1/cfp?type=rss'],
                'problems' => [
                    'href' => 'https://api.test/problems/{name}',
                    'templated' => true,
                ],
            ],
        ], json_decode((string) $response->getBody(), true));
    }

    #[Test]
    public function returnsHalWithoutAcceptHeader(): void
    {
        self::assertSame(
            'application/hal+json',
            self::call('/')->getHeaderLine('Content-Type')
        );
    }

    #[Test]
    #[DataProvider('provideRedirects')]
    public function redirectsOtherClientsToTheList(
        string $uri,
        string $accept,
        string $location
    ): void {
        $response = self::call($uri, $accept);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame($location, $response->getHeaderLine('Location'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function provideRedirects(): array
    {
        return [
            'browser' => ['/', 'text/html,application/xhtml+xml',
                'https://api.test/v1/cfp'],
            'feed' => ['/?type=rss', 'application/rss+xml',
                'https://api.test/v1/cfp?type=rss'],
            'calendar' => ['/?type=calendar', 'text/calendar',
                'https://api.test/v1/cfp?type=calendar'],
        ];
    }
}
