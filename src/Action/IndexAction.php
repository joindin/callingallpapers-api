<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\Settings;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Entry point. JSON clients get a HAL document with links to all
 * endpoints. Browsers, feed readers and calendar apps are redirected to
 * the list of open CfPs; the query string (e.g. ?type=rss) is kept.
 */
final readonly class IndexAction
{
    private const array REDIRECTED = [
        'text/html',
        'application/rss+xml',
        'text/calendar',
    ];

    public function __construct(private Settings $settings)
    {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $base = $this->settings->publicUrl;
        $accept = $request->getHeader('Accept')[0] ?? '';

        foreach (self::REDIRECTED as $type) {
            if (str_contains($accept, $type)) {
                $query = $request->getUri()->getQuery();
                $location = $base . '/v1/cfp'
                    . ($query === '' ? '' : '?' . $query);

                return $response
                    ->withHeader('Location', $location)
                    ->withStatus(302);
            }
        }

        $response->getBody()->write(json_encode([
            '_links' => [
                'self'     => ['href' => $base . '/'],
                'cfps'     => ['href' => $base . '/v1/cfp'],
                'cfp'      => [
                    'href' => $base . '/v1/cfp/{hash}',
                    'templated' => true,
                ],
                'search'   => ['href' => $base . '/v1/search'],
                'calendar' => ['href' => $base . '/v1/cfp?type=calendar'],
                'rss'      => ['href' => $base . '/v1/cfp?type=rss'],
                'problems' => [
                    'href' => $base . '/problems/{name}',
                    'templated' => true,
                ],
            ],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $response->withHeader('Content-Type', 'application/hal+json');
    }
}
