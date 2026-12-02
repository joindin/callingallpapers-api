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
