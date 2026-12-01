<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Action;

use Callingallpapers\Api\PersistenceLayer\CfpPersistenceLayer;
use Callingallpapers\Api\Problem\InvalidField;
use Callingallpapers\Api\Service\CfpFactory;
use Callingallpapers\Api\Settings;
use GuzzleHttp\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class CreateCfpAction
{
    public function __construct(
        private CfpPersistenceLayer $cfps,
        private CfpFactory $factory,
        private ClientInterface $client,
        private Settings $settings,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $params = $request->getParsedBody();
        if (! is_array($params)) {
            throw InvalidField::bodyNotAnArray();
        }

        $cfp = $this->factory->createCfp($params, $this->client);
        $hash = $this->cfps->insert($cfp);

        $uri = $this->settings->publicUrl . '/v1/cfp/' . $hash;

        return $response
            ->withHeader('Location', $uri)
            ->withStatus(201);
    }
}
