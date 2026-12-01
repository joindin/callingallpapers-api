<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

final class CfpExists extends Problem
{
    public static function forEventUri(string $eventUri): self
    {
        return new self(sprintf(
            'There is already a CFP with URL "%1$s".',
            $eventUri
        ));
    }

    public function type(): string
    {
        return 'cfp-exists';
    }

    public function title(): string
    {
        return 'CfP exists';
    }

    public function status(): int
    {
        return 400;
    }
}
