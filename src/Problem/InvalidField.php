<?php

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
