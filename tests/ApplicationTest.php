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

namespace CallingallpapersTest\Api;

use Callingallpapers\Api\Application;
use Callingallpapers\Api\Settings;
use CallingallpapersTest\Api\Support\OpenApiContract;
use CallingallpapersTest\Api\Support\TestDatabase;
use DI\Container;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

/**
 * The HTTP contract of the API, as used by the CLI and the frontend.
 */
final class ApplicationTest extends TestCase
{
    private PDO $pdo;

    /** @var App<Container> */
    private App $app;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        $this->app = Application::create(
            Settings::fromEnvironment(['DB_DSN' => 'sqlite::memory:']),
            [
                PDO::class => $this->pdo,
                ClientInterface::class => new Client([
                    'handler' => HandlerStack::create(new MockHandler([
                        new Response(200),
                        new Response(200),
                    ])),
                ]),
            ]
        );
    }

    /**
     * Sends the request through the app. With $inSpec the request and the
     * response are validated against the OpenAPI spec (if it is current);
     * pass false for calls the spec deliberately does not describe.
     * $validRequest = false checks only the response, for requests that
     * are invalid on purpose.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $form
     */
    private function request(
        string $method,
        string $uri,
        array $headers = [],
        ?array $form = null,
        bool $inSpec = true,
        bool $validRequest = true
    ): ResponseInterface {
        $contract = OpenApiContract::get();
        $request = new ServerRequestFactory()
            ->createServerRequest($method, $contract->baseUrl . $uri);
        $query = parse_url($uri, PHP_URL_QUERY);
        if (is_string($query)) {
            parse_str($query, $params);
            $request = $request->withQueryParams($params);
        }
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($form !== null) {
            $request = $request
                ->withHeader(
                    'Content-Type',
                    'application/x-www-form-urlencoded'
                )
                ->withBody(new StreamFactory()->createStream(
                    http_build_query($form)
                ));
        }

        $response = $this->app->handle($request);
        if ($inSpec) {
            $contract->validate($request, $response, $validRequest);
        }

        return $response;
    }

    /**
     * @param array<string, mixed>|null $form
     */
    private function authorized(
        string $method,
        string $uri,
        ?array $form = null,
        bool $inSpec = true,
        bool $validRequest = true
    ): ResponseInterface {
        return $this->request(
            $method,
            $uri,
            ['Authorization' => 'Bearer ' . TestDatabase::TOKEN],
            $form,
            $inSpec,
            $validRequest
        );
    }

    /**
     * @return array<mixed>
     */
    private static function problem(
        ResponseInterface $response,
        string $type,
        int $status
    ): array {
        self::assertSame($status, $response->getStatusCode());
        self::assertSame(
            'application/problem+json',
            $response->getHeaderLine('Content-Type')
        );
        $data = json_decode((string) $response->getBody(), true);
        self::assertIsArray($data);
        self::assertSame(
            'https://api.callingallpapers.com/problems/' . $type,
            $data['type']
        );
        self::assertSame($status, $data['status']);
        self::assertSame(
            'urn:uuid:' . $response->getHeaderLine('X-Request-Id'),
            $data['instance']
        );

        return $data;
    }

    /**
     * @return array<mixed>
     */
    private static function json(ResponseInterface $response): array
    {
        self::assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type')
        );
        $data = json_decode((string) $response->getBody(), true);
        self::assertIsArray($data);

        return $data;
    }

    private function insertOpenCfp(): string
    {
        return TestDatabase::insertCfp($this->pdo, [
            'hash'           => sha1('http://example.com/open'),
            'event_uri'      => 'http://example.com/open',
            'date_cfp_start' => '2020-01-01 00:00',
            'date_cfp_end'   => '2099-01-01 00:00',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function form(): array
    {
        return [
            'name' => 'New Conference',
            'dateCfpEnd' => '2099-01-01T12:00:00+01:00',
            'dateEventStart' => '2099-06-01T09:00:00+02:00',
            'dateEventEnd' => '2099-06-02T18:00:00+02:00',
            'timezone' => 'Europe/Berlin',
            'uri' => 'https://cfp.example.org',
            'eventUri' => 'https://example.org',
            'description' => 'Talks',
            'location' => 'Berlin',
            'tags[0]' => 'php',
            'source' => 'joind.in',
        ];
    }

    #[Test]
    public function everyResponseHasCorsClacksAndRequestIdHeaders(): void
    {
        $response = $this->request(
            'GET',
            '/v1/unknown',
            ['Origin' => 'https://example.org'],
            inSpec: false
        );

        self::assertNotSame('', $response->getHeaderLine('X-Request-Id'));

        self::assertSame(
            'https://example.org',
            $response->getHeaderLine('Access-Control-Allow-Origin')
        );
        self::assertSame('Origin', $response->getHeaderLine('Vary'));
        self::assertSame(
            'GNU Terry Pratchett',
            $response->getHeaderLine('X-Clacks-Overhead')
        );
    }

    #[Test]
    public function unknownRoutesAreNotFound(): void
    {
        $data = self::problem(
            $this->request('GET', '/v1/unknown', inSpec: false),
            'route-not-found',
            404
        );

        self::assertSame('Not Found', $data['detail']);
    }

    #[Test]
    public function unknownMethodsAreNotAllowed(): void
    {
        $response = $this->authorized('PATCH', '/v1/cfp', inSpec: false);

        self::problem($response, 'method-not-allowed', 405);
        self::assertSame('GET, POST', $response->getHeaderLine('Allow'));
    }

    #[Test]
    public function indexLinksToTheEndpoints(): void
    {
        $response = $this->request('GET', '/');

        self::assertSame(
            'application/hal+json',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString(
            '"https://api.callingallpapers.com/v1/cfp"',
            (string) $response->getBody()
        );
    }

    #[Test]
    public function indexRedirectsFeedReaders(): void
    {
        $response = $this->request('GET', '/?type=rss');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame(
            'https://api.callingallpapers.com/v1/cfp?type=rss',
            $response->getHeaderLine('Location')
        );
    }

    #[Test]
    public function listWithoutOpenCfpsIsNotFound(): void
    {
        $data = self::problem(
            $this->request('GET', '/v1/cfp'),
            'cfp-not-found',
            404
        );

        self::assertSame('No CFPs found', $data['detail']);
    }

    #[Test]
    public function errorsForFeedsArePlainText(): void
    {
        $response = $this->request('GET', '/v1/cfp?type=rss', inSpec: false);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(
            'text/plain',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringStartsWith(
            "404 Not Found\nNo CFPs found\n",
            (string) $response->getBody()
        );
    }

    #[Test]
    public function errorsForBrowsersAreHtml(): void
    {
        $response = $this->request(
            'GET',
            '/v1/cfp',
            ['Accept' => 'text/html'],
            inSpec: false
        );

        self::assertSame(
            'text/html; charset=utf-8',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString(
            '<h1>404 CfP not found</h1>',
            (string) $response->getBody()
        );
    }

    #[Test]
    public function problemTypesAreDocumented(): void
    {
        $response = $this->request(
            'GET',
            '/problems/cfp-not-found',
            inSpec: false
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString(
            '<h1>CfP not found</h1>',
            (string) $response->getBody()
        );
    }

    #[Test]
    public function listShowsOpenCfpsAsJson(): void
    {
        TestDatabase::insertCfp($this->pdo); // closed in 2016
        $hash = $this->insertOpenCfp();

        $response = $this->request('GET', '/v1/cfp');
        $data = self::json($response);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['count' => 1], $data['meta']);
        self::assertIsArray($data['cfps']);
        self::assertIsArray($data['cfps'][0]);
        self::assertSame([
            'name', 'uri', 'dateCfpStart', 'dateCfpEnd', 'location',
            'latitude', 'longitude', 'description', 'dateEventStart',
            'dateEventEnd', 'iconUri', 'eventUri', 'timezone', 'tags',
            'sources', 'lastChange', '_rel',
        ], array_keys($data['cfps'][0]));
        self::assertSame(
            ['cfp_uri' => 'v1/cfp/' . $hash],
            $data['cfps'][0]['_rel']
        );
    }

    #[Test]
    public function listCanBeACalendar(): void
    {
        $this->insertOpenCfp();

        $response = $this->request('GET', '/v1/cfp?type=calendar');

        self::assertSame(
            'text/calendar',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString(
            'SUMMARY:cfp1',
            (string) $response->getBody()
        );
    }

    #[Test]
    public function listCanBeAFeed(): void
    {
        $this->insertOpenCfp();

        $response = $this->request('GET', '/v1/cfp?type=rss');

        self::assertSame(
            'application/rss+xml',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString(
            '<title>cfp1</title>',
            (string) $response->getBody()
        );
    }

    #[Test]
    public function listCanBeHtml(): void
    {
        $this->insertOpenCfp();

        $response = $this->request(
            'GET',
            '/v1/cfp',
            ['Accept' => 'text/html']
        );

        self::assertStringContainsString(
            '<h1>cfp1</h1>',
            (string) $response->getBody()
        );
    }

    #[Test]
    public function getReturnsOneCfp(): void
    {
        $hash = TestDatabase::insertCfp($this->pdo);

        $response = $this->request('GET', '/v1/cfp/' . $hash);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['count' => 1], self::json($response)['meta']);
    }

    #[Test]
    public function getForAnUnknownHashIsNotFound(): void
    {
        self::assertSame(
            404,
            $this->request('GET', '/v1/cfp/unknown')->getStatusCode()
        );
    }

    #[Test]
    public function writingWithoutTokenIsUnauthorized(): void
    {
        $response = $this->request(
            'POST',
            '/v1/cfp',
            [],
            self::form(),
            validRequest: false
        );

        self::problem($response, 'unauthorized', 401);
        self::assertSame(
            'Bearer realm="callingallpapers"',
            $response->getHeaderLine('WWW-Authenticate')
        );
    }

    #[Test]
    public function writingWithAWrongTokenIsUnauthorized(): void
    {
        $response = $this->request(
            'DELETE',
            '/v1/cfp/x',
            ['Authorization' => 'Bearer wrong']
        );

        self::problem($response, 'unauthorized', 401);
        self::assertStringContainsString(
            'error="invalid_token"',
            $response->getHeaderLine('WWW-Authenticate')
        );
    }

    #[Test]
    public function postCreatesACfp(): void
    {
        $hash = sha1('https://example.org');

        $response = $this->authorized('POST', '/v1/cfp', self::form());

        self::assertSame(201, $response->getStatusCode());
        self::assertSame(
            'https://api.callingallpapers.com/v1/cfp/' . $hash,
            $response->getHeaderLine('Location')
        );

        $cfp = self::json($this->request('GET', '/v1/cfp/' . $hash));
        self::assertIsArray($cfp['cfps']);
        self::assertIsArray($cfp['cfps'][0]);
        self::assertSame('New Conference', $cfp['cfps'][0]['name']);
        self::assertSame(
            '2099-01-01T12:00:00+01:00',
            $cfp['cfps'][0]['dateCfpEnd']
        );
        self::assertSame(['php'], $cfp['cfps'][0]['tags']);
        self::assertSame(['joind.in'], $cfp['cfps'][0]['sources']);
    }

    #[Test]
    public function postWithMissingFieldsIsABadRequest(): void
    {
        self::problem(
            $this->authorized(
                'POST',
                '/v1/cfp',
                ['name' => 'x'],
                validRequest: false
            ),
            'missing-fields',
            400
        );
    }

    #[Test]
    public function postingTheSameCfpTwiceIsABadRequest(): void
    {
        $this->authorized('POST', '/v1/cfp', self::form());

        self::problem(
            $this->authorized('POST', '/v1/cfp', self::form()),
            'cfp-exists',
            400
        );
    }

    #[Test]
    public function putUpdatesACfpAndMergesTags(): void
    {
        $this->authorized('POST', '/v1/cfp', self::form());
        $hash = sha1('https://example.org');

        $response = $this->authorized(
            'PUT',
            '/v1/cfp/' . $hash,
            ['name' => 'Renamed', 'tags[0]' => 'web'] + self::form()
        );

        self::assertSame(204, $response->getStatusCode());
        self::assertSame(
            'https://api.callingallpapers.com/v1/cfp/' . $hash,
            $response->getHeaderLine('Location')
        );
        $cfp = self::json($this->request('GET', '/v1/cfp/' . $hash));
        self::assertIsArray($cfp['cfps']);
        self::assertIsArray($cfp['cfps'][0]);
        self::assertSame('Renamed', $cfp['cfps'][0]['name']);
        self::assertSame(['php', 'web'], $cfp['cfps'][0]['tags']);
    }

    #[Test]
    public function deleteRemovesTheCfpFromTheUri(): void
    {
        $hash = TestDatabase::insertCfp($this->pdo);

        $response = $this->authorized('DELETE', '/v1/cfp/' . $hash);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame(
            404,
            $this->request('GET', '/v1/cfp/' . $hash)->getStatusCode()
        );
    }

    #[Test]
    public function searchFindsCfps(): void
    {
        TestDatabase::insertCfp($this->pdo);

        $response = $this->request(
            'GET',
            '/v1/search?date_cfp_end[]=2016-01-01&date_cfp_end_compare[]=>'
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['count' => 1], self::json($response)['meta']);
    }

    #[Test]
    public function searchWithoutParametersIsNotFound(): void
    {
        self::assertSame(
            404,
            $this->request('GET', '/v1/search')->getStatusCode()
        );
    }
}
