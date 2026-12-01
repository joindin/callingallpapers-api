<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

use Throwable;

final class InternalError extends Problem
{
    /**
     * The real message is only logged, never sent to the client.
     */
    public static function unexpected(Throwable $e): self
    {
        return new self('An unexpected error occurred.', [], $e);
    }

    public function type(): string
    {
        return 'internal-error';
    }

    public function title(): string
    {
        return 'Internal error';
    }

    public function status(): int
    {
        return 500;
    }
}
