<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api;

use Callingallpapers\Api\Settings;
use Monolog\Level;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    #[Test]
    public function hasDefaults(): void
    {
        $settings = Settings::fromEnvironment([]);

        self::assertFalse($settings->displayErrorDetails);
        self::assertNull($settings->dbDsn);
        self::assertNull($settings->dbUser);
        self::assertNull($settings->dbPassword);
        self::assertStringEndsWith('/templates', $settings->templatePath);
        self::assertNull($settings->templateCache);
        self::assertSame(Level::Info, $settings->logLevel);
        self::assertSame(
            'https://api.callingallpapers.com',
            $settings->publicUrl
        );
    }

    #[Test]
    public function readsTheEnvironment(): void
    {
        $settings = Settings::fromEnvironment([
            'APP_DEBUG' => '1',
            'DB_DSN' => 'mysql:host=db;dbname=cfp',
            'DB_USER' => 'user',
            'DB_PASSWORD' => 'secret',
            'LOG_LEVEL' => 'DEBUG',
            'PUBLIC_URL' => 'https://api-next.example.com/',
            'TEMPLATE_CACHE' => '/tmp/twig',
        ]);

        self::assertTrue($settings->displayErrorDetails);
        self::assertSame('mysql:host=db;dbname=cfp', $settings->dbDsn);
        self::assertSame('user', $settings->dbUser);
        self::assertSame('secret', $settings->dbPassword);
        self::assertSame(Level::Debug, $settings->logLevel);
        self::assertSame('/tmp/twig', $settings->templateCache);
        self::assertSame(
            'https://api-next.example.com',
            $settings->publicUrl
        );
    }

    #[Test]
    public function unknownLogLevelFallsBackToInfo(): void
    {
        self::assertSame(
            Level::Info,
            Settings::fromEnvironment(['LOG_LEVEL' => 'loud'])->logLevel
        );
    }
}
