<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

final class MethodNotAllowed extends Problem
{
    /**
     * @param list<string> $allowed
     */
    public static function forAllowedMethods(array $allowed): self
    {
        return new self(
            'Method must be one of: ' . implode(', ', $allowed),
            ['Allow' => implode(', ', $allowed)]
        );
    }

    public function type(): string
    {
        return 'method-not-allowed';
    }

    public function title(): string
    {
        return 'Method not allowed';
    }

    public function status(): int
    {
        return 405;
    }
}
