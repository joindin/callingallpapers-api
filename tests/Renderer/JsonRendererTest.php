<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Renderer;

use Callingallpapers\Api\Entity\CfpListMapper;
use Callingallpapers\Api\Renderer\JsonRenderer;
use CallingallpapersTest\Api\Support\Cfps;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;

final class JsonRendererTest extends TestCase
{
    #[Test]
    public function rendersTheMappedList(): void
    {
        $list = Cfps::list(Cfps::one());

        $response = new JsonRenderer(new CfpListMapper())->render(
            new ResponseFactory()->createResponse(),
            $list,
            203
        );

        self::assertSame(203, $response->getStatusCode());
        self::assertSame(
            'application/json;charset=utf-8',
            $response->getHeaderLine('Content-Type')
        );
        self::assertSame(
            new CfpListMapper()->map($list),
            json_decode((string) $response->getBody(), true)
        );
    }
}
