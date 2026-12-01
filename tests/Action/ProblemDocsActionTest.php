<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Action;

use Callingallpapers\Api\Action\ProblemDocsAction;
use Callingallpapers\Api\Problem\RouteNotFound;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Views\Twig;

final class ProblemDocsActionTest extends TestCase
{
    private static function action(): ProblemDocsAction
    {
        return new ProblemDocsAction(
            Twig::create(dirname(__DIR__, 2) . '/templates')
        );
    }

    #[Test]
    #[DataProvider('provideTypes')]
    public function rendersAPageForEachType(
        string $name,
        string $title
    ): void {
        $response = self::action()(
            new ServerRequestFactory()->createServerRequest('GET', '/'),
            new ResponseFactory()->createResponse(),
            ['name' => $name]
        );

        self::assertSame(
            'text/html; charset=utf-8',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString(
            '<h1>' . $title . '</h1>',
            (string) $response->getBody()
        );
    }

    /**
     * @return list<array{string, string}>
     */
    public static function provideTypes(): array
    {
        return [
            ['route-not-found', 'Route not found'],
            ['method-not-allowed', 'Method not allowed'],
            ['unauthorized', 'Unauthorized'],
            ['cfp-not-found', 'CfP not found'],
            ['cfp-exists', 'CfP exists'],
            ['missing-fields', 'Missing fields'],
            ['invalid-field', 'Invalid field'],
            ['event-uri-unreachable', 'Event URI unreachable'],
            ['internal-error', 'Internal error'],
        ];
    }

    #[Test]
    public function unknownTypesAreNotFound(): void
    {
        $this->expectException(RouteNotFound::class);
        self::action()(
            new ServerRequestFactory()->createServerRequest('GET', '/'),
            new ResponseFactory()->createResponse(),
            ['name' => 'layout']
        );
    }
}
