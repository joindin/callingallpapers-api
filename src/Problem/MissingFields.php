<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

final class MissingFields extends Problem
{
    /**
     * @param list<string> $fields
     */
    public static function named(array $fields): self
    {
        return new self(sprintf(
            'The following fields are missing: "%1$s"',
            implode(', ', $fields)
        ));
    }

    public function type(): string
    {
        return 'missing-fields';
    }

    public function title(): string
    {
        return 'Missing fields';
    }

    public function status(): int
    {
        return 400;
    }
}
