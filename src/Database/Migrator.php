<?php

declare(strict_types=1);

namespace Callingallpapers\Api\Database;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;

/**
 * Runs the numbered SQL files in a folder once each, in name order.
 */
final readonly class Migrator
{
    public function __construct(
        private PDO $pdo,
        private string $directory,
    ) {
    }

    /**
     * @return list<string> names of the migrations applied in this run
     */
    public function migrate(): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations ('
            . 'name VARCHAR(255) PRIMARY KEY, '
            . 'applied_at VARCHAR(32) NOT NULL)'
        );

        $statement = $this->pdo->query('SELECT name FROM migrations');
        $done = $statement === false
            ? []
            : $statement->fetchAll(PDO::FETCH_COLUMN);

        $files = glob($this->directory . '/*.sql') ?: [];
        sort($files);

        $applied = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            $this->apply($name, $file);
            $applied[] = $name;
        }

        return $applied;
    }

    private function apply(string $name, string $file): void
    {
        // Reading a directory gives "" or false, depending on the system.
        $sql = @file_get_contents($file);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException(
                'Cannot read migration or migration is empty: ' . $file
            );
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec($sql);
            $this->pdo
                ->prepare(
                    'INSERT INTO migrations (name, applied_at) '
                    . 'VALUES (:name, :applied_at)'
                )
                ->execute([
                    'name' => $name,
                    'applied_at' => new DateTimeImmutable(
                        'now',
                        new DateTimeZone('UTC'),
                    )->format('c'),
                ]);
            // MySQL commits by itself after DDL statements.
            if ($this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
