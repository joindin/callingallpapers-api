<?php

declare(strict_types=1);

namespace Callingallpapers\Api;

use Callingallpapers\Api\Action\CreateCfpAction;
use Callingallpapers\Api\Action\DeleteCfpAction;
use Callingallpapers\Api\Action\GetCfpAction;
use Callingallpapers\Api\Action\IndexAction;
use Callingallpapers\Api\Action\ListCurrentCfpsAction;
use Callingallpapers\Api\Action\ProblemDocsAction;
use Callingallpapers\Api\Action\SearchCfpsAction;
use Callingallpapers\Api\Action\UpdateCfpAction;
use Callingallpapers\Api\Database\ConnectionFactory;
use Callingallpapers\Api\Error\ErrorHandler;
use Callingallpapers\Api\Middleware\Clacks;
use Callingallpapers\Api\Middleware\ConvertTypeToAccept;
use Callingallpapers\Api\Middleware\CORS;
use Callingallpapers\Api\Middleware\OAuth;
use Callingallpapers\Api\Middleware\RequestId;
use DI\Container;
use DI\ContainerBuilder;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Monolog\Handler\StreamHandler;
use OpenApi\Attributes as OA;
use Monolog\Logger;
use PDO;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Log\LoggerInterface;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Views\Twig;

use function DI\factory;

#[OA\Info(
    version: 'set by bin/openapi',
    description: 'Open Calls for Papers, collected from joind.in, '
        . 'confs.tech, Sessionize and others.',
    title: 'Calling All Papers API',
)]
final class Application
{
    /**
     * @param array<string, mixed> $definitions override services, e.g. in
     *                                          tests
     * @return App<Container>
     */
    public static function create(
        Settings $settings,
        array $definitions = []
    ): App {
        $app = AppFactory::createFromContainer(
            self::container($settings, $definitions)
        );

        // Middleware runs in reverse order of adding: RequestId first.
        // ConvertTypeToAccept runs before the error middleware, so errors
        // are rendered in the requested format.
        $app->add(OAuth::class);
        $app->addRoutingMiddleware();
        $app->addBodyParsingMiddleware();
        $app->addErrorMiddleware($settings->displayErrorDetails, true, true)
            ->setDefaultErrorHandler(ErrorHandler::class);
        $app->add(ConvertTypeToAccept::class);
        $app->add(CORS::class);
        $app->add(Clacks::class);
        $app->add(RequestId::class);

        $app->get('/', IndexAction::class);
        $app->get('/v1/cfp', ListCurrentCfpsAction::class);
        $app->post('/v1/cfp', CreateCfpAction::class);
        $app->get('/v1/cfp/{hash}', GetCfpAction::class);
        $app->put('/v1/cfp/{hash}', UpdateCfpAction::class);
        $app->delete('/v1/cfp/{hash}', DeleteCfpAction::class);
        $app->get('/v1/search', SearchCfpsAction::class);
        $app->get('/problems/{name}', ProblemDocsAction::class);

        return $app;
    }

    /**
     * @param array<string, mixed> $definitions
     */
    private static function container(
        Settings $settings,
        array $definitions
    ): Container {
        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            Settings::class => $settings,
            PDO::class => factory(ConnectionFactory::create(...)),
            ResponseFactoryInterface::class => factory(
                static fn (): ResponseFactory => new ResponseFactory()
            ),
            ClientInterface::class => factory(
                static fn (): Client => new Client()
            ),
            LoggerInterface::class => factory(
                static fn (Settings $settings): Logger => new Logger(
                    'callingallpapers-api',
                    [new StreamHandler('php://stderr', $settings->logLevel)]
                )
            ),
            Twig::class => factory(
                static fn (Settings $settings): Twig => Twig::create(
                    $settings->templatePath,
                    ['cache' => $settings->templateCache ?? false]
                )
            ),
        ]);
        $builder->addDefinitions($definitions);

        return $builder->build();
    }
}
