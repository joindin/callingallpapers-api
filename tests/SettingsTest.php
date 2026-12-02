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
