<?php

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
