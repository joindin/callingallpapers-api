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

namespace CallingallpapersTest\Api\Support;

use Callingallpapers\Api\Database\ConnectionFactory;
use Callingallpapers\Api\Database\Migrator;
use Callingallpapers\Api\Settings;
use PDO;

/**
 * In-memory SQLite database with the real migrations applied.
 */
final class TestDatabase
{
    public const string TOKEN = 'test-token';

    public static function create(): PDO
    {
        $pdo = ConnectionFactory::create(
            Settings::fromEnvironment(['DB_DSN' => 'sqlite::memory:'])
        );
        new Migrator($pdo, dirname(__DIR__, 2) . '/migrations')->migrate();
        $pdo->exec(
            "INSERT INTO api_user (token, name) VALUES ('"
            . self::TOKEN . "', 'tester')"
        );

        return $pdo;
    }

    /**
     * Stores a CfP row. CfP and event dates are local times in the CfP's
     * timezone ("2016-04-01 12:00"); they are split into the _date and
     * _time columns.
     *
     * @param array<string, string|float|null> $values override defaults
     */
    public static function insertCfp(PDO $pdo, array $values = []): string
    {
        $row = $values + [
            'hash'             => sha1('http://example.com/2016'),
            'name'             => 'cfp1',
            'uri'              => 'http://cfp.example.com',
            'event_uri'        => 'http://example.com/2016',
            'icon_uri'         => 'http://example.com/2016/icon.png',
            'description'      => 'Bäschreibüng',
            'location'         => 'irgendwo im Taunus',
            'latitude'         => 50.0,
            'longitude'        => 8.0,
            'timezone'         => 'Europe/Berlin',
            'date_cfp_start'   => '2016-02-01 12:00',
            'date_cfp_end'     => '2016-04-01 12:00',
            'date_event_start' => '2016-05-01 12:00',
            'date_event_end'   => '2016-06-01 12:00',
            'tags'             => 'cfp,test,tag',
            'source'           => 'joind.in',
            'last_update'      => '2016-06-01T10:00:00+00:00',
        ];
        $dateFields = [
            'date_cfp_start'   => 'cfp_start',
            'date_cfp_end'     => 'cfp_end',
            'date_event_start' => 'event_start',
            'date_event_end'   => 'event_end',
        ];
        foreach ($dateFields as $field => $column) {
            [$row[$column . '_date'], $row[$column . '_time']] = explode(
                ' ',
                (string) $row[$field]
            );
            unset($row[$field]);
        }
        $columns = array_keys($row);
        $pdo->prepare(sprintf(
            'INSERT INTO cfp (%1$s) VALUES (:%2$s)',
            implode(', ', $columns),
            implode(', :', $columns)
        ))->execute($row);

        return (string) $row['hash'];
    }
}
