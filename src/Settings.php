<?php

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
