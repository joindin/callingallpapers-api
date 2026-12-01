<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Renderer;

use Callingallpapers\Api\Entity\CfpList;
use Callingallpapers\Api\Entity\CfpListMapper;
use Psr\Http\Message\ResponseInterface;

final readonly class JsonRenderer implements RendererInterface
{
    public function __construct(private CfpListMapper $mapper)
    {
    }

    public function render(
        ResponseInterface $response,
        CfpList $list,
        int $status = 200,
        string $template = 'cfp/list.twig'
    ): ResponseInterface {
        return self::json($response, $this->mapper->map($list), $status);
    }

    /**
     * @param array<mixed> $data
     */
    private static function json(
        ResponseInterface $response,
        array $data,
        int $status
    ): ResponseInterface {
        $response->getBody()->write(json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        ));

        return $response
            ->withHeader('Content-Type', 'application/json;charset=utf-8')
            ->withStatus($status);
    }
}
