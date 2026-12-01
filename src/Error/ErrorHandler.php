<?php
/**
 * Copyright (c) The callingallpapers.com Developer Team
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

declare(strict_types=1);

namespace Callingallpapers\Api\Error;

use Callingallpapers\Api\Middleware\RequestId;
use Callingallpapers\Api\Problem\InternalError;
use Callingallpapers\Api\Problem\MethodNotAllowed;
use Callingallpapers\Api\Problem\Problem;
use Callingallpapers\Api\Problem\RouteNotFound;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Throwable;

/**
 * Default error handler for Slim's error middleware.
 *
 * Turns every exception into a problem, logs it with the request ID
 * (4xx as info, 5xx as error; the trace only in debug mode) and renders
 * it. Debug data never goes into the response.
 */
final readonly class ErrorHandler
{
    public function __construct(
        private ProblemRenderer $renderer,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ): ResponseInterface {
        $problem = self::problem($exception);
        $requestId = $request->getAttribute(RequestId::ATTRIBUTE);
        $requestId = is_string($requestId) ? $requestId : '';

        $context = [
            'request_id' => $requestId,
            'type' => $problem->type(),
            'status' => $problem->status(),
            'method' => $request->getMethod(),
            'path' => $request->getUri()->getPath(),
        ];
        if ($displayErrorDetails) {
            $context['exception'] = $exception;
        }
        if ($problem->status() >= 500) {
            $this->logger->error($exception->getMessage(), $context);
        } else {
            $this->logger->info($exception->getMessage(), $context);
        }

        return $this->renderer->render($request, $problem, $requestId);
    }

    private static function problem(Throwable $exception): Problem
    {
        return match (true) {
            $exception instanceof Problem => $exception,
            $exception instanceof HttpNotFoundException
                => RouteNotFound::forRequest(),
            $exception instanceof HttpMethodNotAllowedException
                => MethodNotAllowed::forAllowedMethods(
                    array_values($exception->getAllowedMethods())
                ),
            default => InternalError::unexpected($exception),
        };
    }
}
