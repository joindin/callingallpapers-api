<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

final class RouteNotFound extends Problem
{
    public static function forRequest(): self
    {
        return new self('Not Found');
    }

    public function type(): string
    {
        return 'route-not-found';
    }

    public function title(): string
    {
        return 'Route not found';
    }

    public function status(): int
    {
        return 404;
    }
}
