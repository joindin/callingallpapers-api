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

use Callingallpapers\Api\Middleware\CORS;
use CallingallpapersTest\Api\Support\RequestHandlerStub;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Factory\ServerRequestFactory;

final class CORSTest extends TestCase
{
    private static function process(string $origin): ResponseInterface
    {
        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/');
        if ($origin !== '') {
            $request = $request->withHeader('Origin', $origin);
        }

        return new CORS()->process($request, new RequestHandlerStub());
    }

    #[Test]
    public function allowsTheOriginOfTheRequest(): void
    {
        $response = self::process('https://callingallpapers.com');

        self::assertSame(
            'https://callingallpapers.com',
            $response->getHeaderLine('Access-Control-Allow-Origin')
        );
        self::assertSame(
            'X-Request-Id, Location',
            $response->getHeaderLine('Access-Control-Expose-Headers')
        );
        self::assertSame('Origin', $response->getHeaderLine('Vary'));
    }

    #[Test]
    public function sendsNoCorsHeadersWithoutOrigin(): void
    {
        $response = self::process('');

        self::assertFalse(
            $response->hasHeader('Access-Control-Allow-Origin')
        );
        self::assertFalse(
            $response->hasHeader('Access-Control-Expose-Headers')
        );
        self::assertSame('Origin', $response->getHeaderLine('Vary'));
    }
}
