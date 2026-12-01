<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

use Throwable;

final class EventUriUnreachable extends Problem
{
    public static function because(Throwable $e): self
    {
        return new self(
            'Event-URI could not be verified: ' . $e->getMessage(),
            [],
            $e
        );
    }

    public function type(): string
    {
        return 'event-uri-unreachable';
    }

    public function title(): string
    {
        return 'Event URI unreachable';
    }

    public function status(): int
    {
        return 400;
    }
}
