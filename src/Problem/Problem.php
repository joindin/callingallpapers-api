<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Problem;

use RuntimeException;
use Throwable;

/**
 * An error that is sent to the client as problem details (RFC 9457).
 *
 * Each subclass is one problem type. Its documentation page is
 * <PUBLIC_URL>/problems/<type>. Subclasses are only created through
 * their named factories.
 */
abstract class Problem extends RuntimeException
{
    /**
     * @param array<string, string> $headers extra response headers
     */
    protected function __construct(
        string $detail,
        private readonly array $headers = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($detail, 0, $previous);
    }

    /**
     * Name of the problem type, the last part of its URI.
     */
    abstract public function type(): string;

    abstract public function title(): string;

    abstract public function status(): int;

    public function detail(): string
    {
        return $this->getMessage();
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }
}
