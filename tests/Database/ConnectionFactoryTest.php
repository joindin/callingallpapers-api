<?php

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
