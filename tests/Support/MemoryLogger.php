<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Support;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Keeps logged entries in memory: [level, message, context].
 */
final class MemoryLogger extends AbstractLogger
{
    /** @var list<array{string, string, array<mixed>}> */
    public array $entries = [];

    /**
     * @param array<mixed> $context
     */
    public function log(
        mixed $level,
        string|Stringable $message,
        array $context = []
    ): void {
        $this->entries[] = [
            is_string($level) ? $level : '',
            (string) $message,
            $context,
        ];
    }
}
