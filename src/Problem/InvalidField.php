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

use Throwable;

final class InvalidField extends Problem
{
    public static function invalidDate(string $value, Throwable $e): self
    {
        return new self('Invalid date: ' . $value, [], $e);
    }

    public static function unknownTimezone(
        string $value,
        Throwable $e
    ): self {
        return new self('Unknown timezone: ' . $value, [], $e);
    }

    public static function latitudeOutOfRange(float $latitude): self
    {
        return new self(sprintf(
            'latitude has to be within a range of -90.0 to 90.0 '
            . 'but is %1$f',
            $latitude
        ));
    }

    public static function longitudeOutOfRange(float $longitude): self
    {
        return new self(sprintf(
            'longitude has to be within a range of -180.0 to 180.0 '
            . 'but is %1$f',
            $longitude
        ));
    }

    public static function bodyNotAnArray(): self
    {
        return new self('Expected array');
    }

    public static function noHash(): self
    {
        return new self('No Hash given');
    }

    public function type(): string
    {
        return 'invalid-field';
    }

    public function title(): string
    {
        return 'Invalid field';
    }

    public function status(): int
    {
        return 400;
    }
}
