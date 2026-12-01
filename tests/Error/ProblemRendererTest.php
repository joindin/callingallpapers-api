<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Error;

use Callingallpapers\Api\Error\ProblemRenderer;
use Callingallpapers\Api\Problem\CfpNotFound;
use Callingallpapers\Api\Problem\Problem;
use Callingallpapers\Api\Problem\Unauthorized;
use Callingallpapers\Api\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Views\Twig;

final class ProblemRendererTest extends TestCase
{
    private const string ID = '0c4b2c1e-2f4e-4a8b-9c1d-111111111111';

    private static function render(
        string $accept,
        ?Problem $problem = null
    ): ResponseInterface {
        $renderer = new ProblemRenderer(
            new ResponseFactory(),
            Twig::create(dirname(__DIR__, 2) . '/templates'),
            Settings::fromEnvironment(['PUBLIC_URL' => 'https://api.test/'])
        );
        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/');
        if ($accept !== '') {
            $request = $request->withHeader('Accept', $accept);
        }

        return $renderer->render(
            $request,
            $problem ?? CfpNotFound::none(),
            self::ID
        );
    }

    #[Test]
    public function rendersProblemJsonByDefault(): void
    {
        $response = self::render('');

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(
            'application/problem+json',
            $response->getHeaderLine('Content-Type')
        );
        self::assertSame([
            'type' => 'https://api.test/problems/cfp-not-found',
            'title' => 'CfP not found',
            'status' => 404,
            'detail' => 'No CFPs found',
            'instance' => 'urn:uuid:' . self::ID,
        ], json_decode((string) $response->getBody(), true));
    }

    #[Test]
    public function rendersHtmlForHtmlRequests(): void
    {
        $response = self::render('text/html,application/xhtml+xml');
        $body = (string) $response->getBody();

        self::assertSame(
            'text/html; charset=utf-8',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString('404 CfP not found', $body);
        self::assertStringContainsString('No CFPs found', $body);
        self::assertStringContainsString(
            'href="https://api.test/problems/cfp-not-found"',
            $body
        );
        self::assertStringContainsString('urn:uuid:' . self::ID, $body);
    }

    #[Test]
    #[DataProvider('provideFeedTypes')]
    public function rendersTextForFeedAndCalendarRequests(
        string $accept
    ): void {
        $response = self::render($accept);

        self::assertSame(
            'text/plain',
            $response->getHeaderLine('Content-Type')
        );
        self::assertSame(
            "404 Not Found\n"
            . "No CFPs found\n"
            . "Type: https://api.test/problems/cfp-not-found\n"
            . 'Request ID: urn:uuid:' . self::ID . "\n",
            (string) $response->getBody()
        );
    }

    /**
     * @return list<array{string}>
     */
    public static function provideFeedTypes(): array
    {
        return [['application/rss+xml'], ['text/calendar']];
    }

    #[Test]
    public function addsTheHeadersOfTheProblem(): void
    {
        $response = self::render('', Unauthorized::noToken());

        self::assertSame(401, $response->getStatusCode());
        self::assertSame(
            'Bearer realm="callingallpapers"',
            $response->getHeaderLine('WWW-Authenticate')
        );
    }
}
