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

namespace CallingallpapersTest\Api\Renderer;

use Callingallpapers\Api\Entity\CfpListMapper;
use Callingallpapers\Api\Renderer\IcalendarRenderer;
use Callingallpapers\Api\Renderer\JsonRenderer;
use Callingallpapers\Api\Renderer\RendererResolver;
use Callingallpapers\Api\Renderer\RssRenderer;
use Callingallpapers\Api\Renderer\TwigRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Views\Twig;

final class RendererResolverTest extends TestCase
{
    /**
     * @param class-string $expected
     */
    #[Test]
    #[DataProvider('provideAcceptHeaders')]
    public function picksTheRendererFromTheAcceptHeader(
        string $accept,
        string $expected
    ): void {
        $mapper = new CfpListMapper();
        $resolver = new RendererResolver(
            new JsonRenderer($mapper),
            new IcalendarRenderer(),
            new RssRenderer(),
            new TwigRenderer(
                Twig::create(dirname(__DIR__, 2) . '/templates'),
                $mapper
            ),
        );
        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/');
        if ($accept !== '') {
            $request = $request->withHeader('Accept', $accept);
        }

        self::assertInstanceOf(
            $expected,
            $resolver->forRequest($request)
        );
    }

    /**
     * @return list<array{string, class-string}>
     */
    public static function provideAcceptHeaders(): array
    {
        return [
            ['', JsonRenderer::class],
            ['application/json', JsonRenderer::class],
            ['text/calendar', IcalendarRenderer::class],
            ['application/rss+xml', RssRenderer::class],
            ['text/html,application/xhtml+xml', TwigRenderer::class],
        ];
    }
}
