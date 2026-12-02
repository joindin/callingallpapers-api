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

use Callingallpapers\Api\Renderer\IcalendarRenderer;
use CallingallpapersTest\Api\Support\Cfps;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;

final class IcalendarRendererTest extends TestCase
{
    #[Test]
    public function rendersOneEventPerCfp(): void
    {
        $cfp = Cfps::one();

        $response = new IcalendarRenderer()->render(
            new ResponseFactory()->createResponse(),
            Cfps::list($cfp)
        );
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            'text/calendar',
            $response->getHeaderLine('Content-Type')
        );
        self::assertStringContainsString('BEGIN:VCALENDAR', $body);
        self::assertStringContainsString('SUMMARY:PHP Conference', $body);
        self::assertStringContainsString(
            'DTSTART;TZID=Europe/Berlin:20260101T120000',
            $body
        );
        self::assertStringContainsString(
            'DTEND;TZID=Europe/Berlin:20260201T120000',
            $body
        );
        self::assertStringContainsString(
            'UID:v1/cfp/' . $cfp->getHash(),
            $body
        );
        self::assertStringContainsString('GEO:50.110922;8.682127', $body);
        self::assertStringContainsString('LOCATION:Frankfurt', $body);
    }

    #[Test]
    public function leavesOutGeoWithoutCoordinates(): void
    {
        $cfp = Cfps::one();
        $cfp->setLatitude(null);

        $body = (string) new IcalendarRenderer()->render(
            new ResponseFactory()->createResponse(),
            Cfps::list($cfp)
        )->getBody();

        self::assertStringNotContainsString('GEO:', $body);
    }
}
