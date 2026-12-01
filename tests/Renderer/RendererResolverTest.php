<?php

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
