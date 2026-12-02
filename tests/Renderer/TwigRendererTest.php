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

use Callingallpapers\Api\Entity\CfpList;
use Callingallpapers\Api\Entity\CfpListMapper;
use Callingallpapers\Api\Renderer\TwigRenderer;
use CallingallpapersTest\Api\Support\Cfps;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Views\Twig;

final class TwigRendererTest extends TestCase
{
    private static function renderer(): TwigRenderer
    {
        return new TwigRenderer(
            Twig::create([
                dirname(__DIR__, 2) . '/templates',
                dirname(__DIR__) . '/Support/templates',
            ]),
            new CfpListMapper()
        );
    }

    #[Test]
    public function rendersTheListAsEscapedHtml(): void
    {
        $response = self::renderer()->render(
            new ResponseFactory()->createResponse(),
            Cfps::list(Cfps::one())
        );
        $body = (string) $response->getBody();

        self::assertSame(
            'text/html; charset=utf-8',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString('<h1>PHP Conference</h1>', $body);
        self::assertStringContainsString(
            'A &lt;b&gt;great&lt;/b&gt; event',
            $body
        );
    }

    #[Test]
    public function rendersTheGivenTemplate(): void
    {
        $response = self::renderer()->render(
            new ResponseFactory()->createResponse(),
            new CfpList(),
            200,
            'count.twig'
        );

        self::assertSame("count: 0\n", (string) $response->getBody());
    }
}
