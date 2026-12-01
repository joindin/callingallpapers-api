<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Renderer;

use Callingallpapers\Api\Renderer\RssRenderer;
use CallingallpapersTest\Api\Support\Cfps;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;

final class RssRendererTest extends TestCase
{
    #[Test]
    public function rendersOneItemPerValidCfp(): void
    {
        $invalid = Cfps::one();
        $invalid->setUri('');
        $invalid->setName('Invalid');

        $response = new RssRenderer()->render(
            new ResponseFactory()->createResponse(),
            Cfps::list(Cfps::one(), $invalid)
        );
        $feed = simplexml_load_string((string) $response->getBody());

        self::assertSame(
            'application/rss+xml',
            $response->getHeaderLine('Content-Type')
        );
        self::assertNotFalse($feed);
        self::assertCount(1, $feed->channel->item);
        self::assertSame(
            'PHP Conference',
            (string) $feed->channel->item[0]->title
        );
        self::assertSame(
            'https://cfp.example.com',
            (string) $feed->channel->item[0]->link
        );
    }
}
