<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

final class CfpNotFound extends Problem
{
    public static function none(): self
    {
        return new self('No CFPs found');
    }

    public function type(): string
    {
        return 'cfp-not-found';
    }

    public function title(): string
    {
        return 'CfP not found';
    }

    public function status(): int
    {
        return 404;
    }
}
