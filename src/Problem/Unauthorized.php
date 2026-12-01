<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

final class Unauthorized extends Problem
{
    public static function noToken(): self
    {
        return new self(
            'No Access-Token provided',
            ['WWW-Authenticate' => 'Bearer realm="callingallpapers"']
        );
    }

    public static function invalidToken(): self
    {
        return new self(
            'Invalid Access-Token provided',
            ['WWW-Authenticate' => 'Bearer realm="callingallpapers", '
                . 'error="invalid_token", '
                . 'error_description="Invalid Access-Token provided"']
        );
    }

    public function type(): string
    {
        return 'unauthorized';
    }

    public function title(): string
    {
        return 'Unauthorized';
    }

    public function status(): int
    {
        return 401;
    }
}
