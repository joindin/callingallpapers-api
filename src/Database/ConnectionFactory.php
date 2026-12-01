<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Database;

use Callingallpapers\Api\MissingSetting;
use Callingallpapers\Api\Settings;
use PDO;

final class ConnectionFactory
{
    /**
     * @throws MissingSetting when DB_DSN is not set
     */
    public static function create(Settings $settings): PDO
    {
        if ($settings->dbDsn === null) {
            throw MissingSetting::named('DB_DSN');
        }

        $pdo = new PDO(
            $settings->dbDsn,
            $settings->dbUser,
            $settings->dbPassword,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ],
        );

        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            // WAL lets readers work while the CLI writes.
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        return $pdo;
    }
}
