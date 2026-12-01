<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Renderer;

use Callingallpapers\Api\Entity\CfpList;
use Psr\Http\Message\ResponseInterface;

interface RendererInterface
{
    /**
     * @param string $template only used by the HTML renderer
     */
    public function render(
        ResponseInterface $response,
        CfpList $list,
        int $status = 200,
        string $template = 'cfp/list.twig'
    ): ResponseInterface;
}
