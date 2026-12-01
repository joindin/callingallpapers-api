<?php

declare(strict_types=1);

namespace Callingallpapers\Api;

use RuntimeException;

/**
 * A required environment variable is not set.
 */
final class MissingSetting extends RuntimeException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function named(string $name): self
    {
        return new self(sprintf(
            'Environment variable %1$s is not set.',
            $name
        ));
    }
}
