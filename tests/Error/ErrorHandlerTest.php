<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Error;

use Callingallpapers\Api\Error\ErrorHandler;
use Callingallpapers\Api\Error\ProblemRenderer;
use Callingallpapers\Api\Problem\CfpNotFound;
use Callingallpapers\Api\Settings;
use CallingallpapersTest\Api\Support\MemoryLogger;
use Exception;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Views\Twig;
use Throwable;

final class ErrorHandlerTest extends TestCase
{
    private MemoryLogger $logger;

    private ServerRequestInterface $request;

    protected function setUp(): void
    {
        $this->logger = new MemoryLogger();
        $this->request = new ServerRequestFactory()
            ->createServerRequest('GET', '/v1/cfp/x')
            ->withAttribute('request_id', 'the-id');
    }

    private function handle(
        Throwable $exception,
        bool $debug = false
    ): ResponseInterface {
        $handler = new ErrorHandler(
            new ProblemRenderer(
                new ResponseFactory(),
                Twig::create(dirname(__DIR__, 2) . '/templates'),
                Settings::fromEnvironment([])
            ),
            $this->logger
        );

        return $handler($this->request, $exception, $debug, true, true);
    }

    /**
     * @return array<mixed>
     */
    private static function json(ResponseInterface $response): array
    {
        $data = json_decode((string) $response->getBody(), true);
        self::assertIsArray($data);

        return $data;
    }

    #[Test]
    public function rendersProblems(): void
    {
        $data = self::json($this->handle(CfpNotFound::none()));

        self::assertSame(
            'https://api.callingallpapers.com/problems/cfp-not-found',
            $data['type']
        );
        self::assertSame('urn:uuid:the-id', $data['instance']);
    }

    #[Test]
    public function mapsUnknownRoutes(): void
    {
        $response = $this->handle(new HttpNotFoundException($this->request));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(
            'https://api.callingallpapers.com/problems/route-not-found',
            self::json($response)['type']
        );
    }

    #[Test]
    public function mapsWrongMethods(): void
    {
        $exception = new HttpMethodNotAllowedException($this->request);
        $exception->setAllowedMethods(['GET', 'POST']);

        $response = $this->handle($exception);

        self::assertSame(405, $response->getStatusCode());
        self::assertSame('GET, POST', $response->getHeaderLine('Allow'));
    }

    #[Test]
    public function hidesTheMessageOfUnexpectedErrors(): void
    {
        $response = $this->handle(new Exception('SQLSTATE secret'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(
            'An unexpected error occurred.',
            self::json($response)['detail']
        );
        self::assertStringNotContainsString(
            'secret',
            (string) $response->getBody()
        );
    }

    #[Test]
    public function logsClientErrorsAsInfoAndServerErrorsAsError(): void
    {
        $this->handle(CfpNotFound::none());
        $this->handle(new Exception('SQLSTATE secret'));

        self::assertSame(
            [['info', 'No CFPs found'], ['error', 'SQLSTATE secret']],
            array_map(
                static fn (array $entry): array => [$entry[0], $entry[1]],
                $this->logger->entries
            )
        );
        self::assertSame('the-id', $this->logger->entries[0][2]['request_id']);
        self::assertSame(
            'cfp-not-found',
            $this->logger->entries[0][2]['type']
        );
    }

    #[Test]
    public function logsTheTraceOnlyInDebugMode(): void
    {
        $this->handle(new Exception('x'));
        $this->handle(new Exception('y'), true);

        self::assertArrayNotHasKey(
            'exception',
            $this->logger->entries[0][2]
        );
        self::assertArrayHasKey('exception', $this->logger->entries[1][2]);
        self::assertArrayNotHasKey(
            'trace',
            self::json($this->handle(new Exception('z'), true))
        );
    }
}
