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

namespace CallingallpapersTest\Api\Database;

use Callingallpapers\Api\Database\ConnectionFactory;
use Callingallpapers\Api\MissingSetting;
use Callingallpapers\Api\Settings;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConnectionFactoryTest extends TestCase
{
    #[Test]
    public function failsWithoutDsn(): void
    {
        $this->expectException(MissingSetting::class);
        $this->expectExceptionMessage(
            'Environment variable DB_DSN is not set.'
        );
        ConnectionFactory::create(Settings::fromEnvironment([]));
    }

    #[Test]
    public function configuresSqlite(): void
    {
        $pdo = ConnectionFactory::create(
            Settings::fromEnvironment(['DB_DSN' => 'sqlite::memory:'])
        );

        self::assertSame(
            PDO::ERRMODE_EXCEPTION,
            $pdo->getAttribute(PDO::ATTR_ERRMODE)
        );
        self::assertSame(
            PDO::FETCH_ASSOC,
            $pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE)
        );
        self::assertSame('1', self::pragma($pdo, 'foreign_keys'));
        self::assertSame('5000', self::pragma($pdo, 'busy_timeout'));
    }

    private static function pragma(PDO $pdo, string $name): string
    {
        $statement = $pdo->query('PRAGMA ' . $name);
        self::assertNotFalse($statement);
        $value = $statement->fetchColumn();
        self::assertIsScalar($value);

        return (string) $value;
    }
}
