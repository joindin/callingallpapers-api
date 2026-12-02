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

final class Unauthorized extends Problem
{
    public static function noToken(): self
    {
        return new self(
            'No Access-Token provided',
            ['WWW-Authenticate' => 'Bearer realm="callingallpapers"']
        );
    }

    public static function invalidToken(): self
    {
        return new self(
            'Invalid Access-Token provided',
            ['WWW-Authenticate' => 'Bearer realm="callingallpapers", '
                . 'error="invalid_token", '
                . 'error_description="Invalid Access-Token provided"']
        );
    }

    public function type(): string
    {
        return 'unauthorized';
    }

    public function title(): string
    {
        return 'Unauthorized';
    }

    public function status(): int
    {
        return 401;
    }
}
