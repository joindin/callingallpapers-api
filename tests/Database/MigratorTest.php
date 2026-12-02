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

use Callingallpapers\Api\Database\Migrator;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigratorTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/migrator-' . uniqid();
        mkdir($this->directory);
        file_put_contents(
            $this->directory . '/002_second.sql',
            'CREATE TABLE b (id INTEGER)'
        );
        file_put_contents(
            $this->directory . '/001_first.sql',
            'CREATE TABLE a (id INTEGER)'
        );
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            is_dir($file) ? rmdir($file) : unlink($file);
        }
        rmdir($this->directory);
    }

    #[Test]
    public function appliesMigrationsInNameOrderOnlyOnce(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $migrator = new Migrator($pdo, $this->directory);

        self::assertSame(
            ['001_first.sql', '002_second.sql'],
            $migrator->migrate()
        );
        self::assertSame([], $migrator->migrate());

        file_put_contents(
            $this->directory . '/003_third.sql',
            'CREATE TABLE c (id INTEGER)'
        );
        self::assertSame(['003_third.sql'], $migrator->migrate());
    }

    #[Test]
    public function rollsBackAFailingMigration(): void
    {
        file_put_contents(
            $this->directory . '/003_broken.sql',
            'CREATE TABLE c (id INTEGER); NOT SQL'
        );
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        try {
            new Migrator($pdo, $this->directory)->migrate();
            self::fail('Expected the broken migration to fail');
        } catch (\PDOException) {
        }

        $applied = $pdo->query('SELECT name FROM migrations ORDER BY name');
        self::assertNotFalse($applied);
        self::assertSame(
            ['001_first.sql', '002_second.sql'],
            $applied->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    #[Test]
    public function failsForAnUnreadableFile(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        mkdir($this->directory . '/004_dir.sql');

        $this->expectException(RuntimeException::class);
        new Migrator($pdo, $this->directory)->migrate();
    }

    #[Test]
    public function failsForAnEmptyFile(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        file_put_contents($this->directory . '/004_empty.sql', " \n");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('004_empty.sql');
        new Migrator($pdo, $this->directory)->migrate();
    }
}
