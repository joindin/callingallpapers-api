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

namespace Callingallpapers\Api;

use Monolog\Level;

/**
 * Runtime configuration, read from environment variables.
 */
final readonly class Settings
{
    private function __construct(
        public bool $displayErrorDetails,
        public ?string $dbDsn,
        public ?string $dbUser,
        public ?string $dbPassword,
        public string $templatePath,
        public ?string $templateCache,
        public Level $logLevel,
        public string $publicUrl,
    ) {
    }

    /**
     * @param array<string, string> $env usually getenv()
     */
    public static function fromEnvironment(array $env): self
    {
        $root = dirname(__DIR__);

        return new self(
            displayErrorDetails: ($env['APP_DEBUG'] ?? '') === '1',
            dbDsn: $env['DB_DSN'] ?? null,
            dbUser: $env['DB_USER'] ?? null,
            dbPassword: $env['DB_PASSWORD'] ?? null,
            templatePath: $root . '/templates',
            templateCache: $env['TEMPLATE_CACHE'] ?? null,
            logLevel: self::level($env['LOG_LEVEL'] ?? ''),
            publicUrl: rtrim(
                $env['PUBLIC_URL'] ?? 'https://api.callingallpapers.com',
                '/'
            ),
        );
    }

    /**
     * LOG_LEVEL is a PSR-3 level name, e.g. "debug". Default and fallback
     * for unknown names: info.
     */
    private static function level(string $name): Level
    {
        foreach (Level::cases() as $level) {
            if (strcasecmp($level->name, $name) === 0) {
                return $level;
            }
        }

        return Level::Info;
    }
}
