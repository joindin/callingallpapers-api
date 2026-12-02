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

use Callingallpapers\Api\Middleware\RequestId;
use CallingallpapersTest\Api\Support\RequestHandlerStub;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

final class RequestIdTest extends TestCase
{
    private const string UUID4
        = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-'
        . '[0-9a-f]{12}$/';

    #[Test]
    public function addsTheSameIdToRequestAndResponse(): void
    {
        $handler = new RequestHandlerStub();

        $response = new RequestId()->process(
            new ServerRequestFactory()->createServerRequest('GET', '/'),
            $handler
        );

        $id = $response->getHeaderLine('X-Request-Id');
        self::assertMatchesRegularExpression(self::UUID4, $id);
        self::assertSame(
            $id,
            $handler->request?->getAttribute('request_id')
        );
    }

    #[Test]
    public function ignoresAnIncomingId(): void
    {
        $response = new RequestId()->process(
            new ServerRequestFactory()
                ->createServerRequest('GET', '/')
                ->withHeader('X-Request-Id', 'from-proxy'),
            new RequestHandlerStub()
        );

        self::assertNotSame(
            'from-proxy',
            $response->getHeaderLine('X-Request-Id')
        );
    }
}
