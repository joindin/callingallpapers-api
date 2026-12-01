<?php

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
