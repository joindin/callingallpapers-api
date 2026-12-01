<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\Problem\RouteNotFound;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Views\Twig;

/**
 * Documentation page for a problem type, the target of the "type" URI.
 */
final readonly class ProblemDocsAction
{
    private const array TYPES = [
        'route-not-found',
        'method-not-allowed',
        'unauthorized',
        'cfp-not-found',
        'cfp-exists',
        'missing-fields',
        'invalid-field',
        'event-uri-unreachable',
        'internal-error',
    ];

    public function __construct(private Twig $twig)
    {
    }

    /**
     * @param array{name: string} $args
     */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        if (! in_array($args['name'], self::TYPES, true)) {
            throw RouteNotFound::forRequest();
        }

        return $this->twig->render(
            $response->withHeader('Content-Type', 'text/html; charset=utf-8'),
            'problems/' . $args['name'] . '.twig'
        );
    }
}
