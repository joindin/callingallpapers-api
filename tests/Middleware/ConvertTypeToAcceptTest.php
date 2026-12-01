<?php
/**
 * Copyright (c) 2016-2016} Andreas Heigl<andreas@heigl.org>
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 *
 * @author    Andreas Heigl<andreas@heigl.org>
 * @copyright 2016-2016 Andreas Heigl
 * @license   http://www.opensource.org/licenses/mit-license.php MIT-License
 * @version   0.0
 * @since     01.05.2016
 * @link      http://github.com/heiglandreas/callingallpapers
 */

declare(strict_types=1);

namespace CallingallpapersTest\Api\Middleware;

use Callingallpapers\Api\Middleware\ConvertTypeToAccept;
use CallingallpapersTest\Api\Support\RequestHandlerStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ConvertTypeToAcceptTest extends TestCase
{
    #[Test]
    #[DataProvider('provideUnchangedQueries')]
    public function requestIsUnchangedWithoutKnownTypeParameter(
        string $queryString
    ): void {
        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/echo?' . $queryString);
        parse_str($queryString, $query);
        $request = $request->withQueryParams($query);
        $handler = new RequestHandlerStub();

        new ConvertTypeToAccept()->process($request, $handler);

        self::assertSame($request, $handler->request);
    }

    /**
     * @return list<array{string}>
     */
    public static function provideUnchangedQueries(): array
    {
        return [
            [''],
            ['foo=bar'],
            ['type=foo'],
            ['type[]=rss'],
        ];
    }

    #[Test]
    #[DataProvider('provideTypes')]
    public function acceptIsSetWithProperGetParameter(
        string $parameter,
        string $acceptHeader
    ): void {
        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/echo')
            ->withQueryParams(['type' => $parameter]);
        $handler = new RequestHandlerStub();

        new ConvertTypeToAccept()->process($request, $handler);

        self::assertSame(
            [$acceptHeader],
            $handler->request?->getHeader('Accept')
        );
    }

    /**
     * @return list<array{string, string}>
     */
    public static function provideTypes(): array
    {
        return [
            ['calendar', 'text/calendar'],
            ['rss', 'application/rss+xml'],
            ['RSS', 'application/rss+xml'],
        ];
    }
}
