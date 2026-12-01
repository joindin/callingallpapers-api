<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Error;

use Callingallpapers\Api\Problem\Problem;
use Callingallpapers\Api\Settings;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Views\Twig;

/**
 * Renders a problem in the format the client asked for:
 * HTML for text/html, text/plain for RSS and calendar requests,
 * otherwise application/problem+json (RFC 9457).
 */
final readonly class ProblemRenderer
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Twig $twig,
        private Settings $settings,
    ) {
    }

    public function render(
        ServerRequestInterface $request,
        Problem $problem,
        string $requestId
    ): ResponseInterface {
        $response = $this->responseFactory
            ->createResponse($problem->status());
        foreach ($problem->headers() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        $data = [
            'type'     => $this->settings->publicUrl . '/problems/'
                . $problem->type(),
            'title'    => $problem->title(),
            'status'   => $problem->status(),
            'detail'   => $problem->detail(),
            'instance' => 'urn:uuid:' . $requestId,
        ];

        $accept = $request->getHeader('Accept')[0] ?? '';

        return match (true) {
            str_contains($accept, 'text/html') => $this->twig->render(
                $response->withHeader('Content-Type', 'text/html'),
                'error.twig',
                $data
            ),
            str_contains($accept, 'text/calendar'),
            str_contains($accept, 'application/rss+xml') => self::text(
                $response,
                $data
            ),
            default => self::json($response, $data),
        };
    }

    /**
     * @param array{type: string, detail: string, instance: string} $data
     */
    private static function text(
        ResponseInterface $response,
        array $data
    ): ResponseInterface {
        $response->getBody()->write(implode("\n", [
            $response->getStatusCode() . ' ' . $response->getReasonPhrase(),
            $data['detail'],
            'Type: ' . $data['type'],
            'Request ID: ' . $data['instance'],
        ]) . "\n");

        return $response->withHeader('Content-Type', 'text/plain');
    }

    /**
     * @param array<string, string|int> $data
     */
    private static function json(
        ResponseInterface $response,
        array $data
    ): ResponseInterface {
        $response->getBody()->write(json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        ));

        return $response->withHeader(
            'Content-Type',
            'application/problem+json'
        );
    }
}
