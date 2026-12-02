<?php
/**
 * Copyright (c) The callingallpapers.com Developer Team
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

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
