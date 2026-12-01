<?php

/**
 * Copyright (c) 2016-2016} Andreas Heigl<andreas@heigl.org>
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
 *
 * @author    Andreas Heigl<andreas@heigl.org>
 * @copyright 2016-2016 Andreas Heigl
 * @license   http://www.opensource.org/licenses/mit-license.php MIT-License
 * @version   0.0
 * @since     19.01.2016
 * @link      http://github.com/joindin/callingallpapers-api
 */

declare(strict_types=1);

namespace Callingallpapers\Api\PersistenceLayer;

use Callingallpapers\Api\Entity\Cfp;
use Callingallpapers\Api\Entity\CfpList;
use Callingallpapers\Api\Problem\CfpExists;
use Callingallpapers\Api\Problem\CfpNotFound;
use Callingallpapers\Api\Problem\InvalidField;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use PDO;
use PDOStatement;

/**
 * Stores CfPs with portable SQL.
 *
 * CfP and event dates are stored as local date and time in the CfP's
 * timezone, never as UTC. Filtering and sorting by date happens in PHP.
 * last_update is a past moment and stored in UTC.
 */
class CfpPersistenceLayer
{
    private const array DATE_FIELDS = [
        'date_cfp_end',
        'date_cfp_start',
        'date_event_end',
        'date_event_start',
    ];

    private const array TEXT_FIELDS = ['name', 'tags'];

    private const array NUMBER_FIELDS = ['latitude', 'longitude'];

    private const array COMPARATORS = ['=', '<', '>', '<>'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function insert(Cfp $cfp): string
    {
        try {
            $this->select($cfp->getHash());
            $cfpExists = true;
        } catch (CfpNotFound) {
            $cfpExists = false;
        }

        if ($cfpExists) {
            throw CfpExists::forEventUri($cfp->getEventUri());
        }

        if ($cfp->getDateCfpStart()->getTimestamp() < 10000) {
            $cfp->setDateCfpStart(new DateTimeImmutable());
        }

        $row = $this->toRow($cfp);
        $row['last_update'] = self::now();

        $columns = array_keys($row);
        $statement = $this->pdo->prepare(sprintf(
            'INSERT INTO cfp (%1$s) VALUES (:%2$s)',
            implode(', ', $columns),
            implode(', :', $columns)
        ));

        $statement->execute($row);

        return $row['hash'];
    }

    /**
     * Tags and sources are merged with the stored ones. The CfP start date
     * is only changed when the new one is set.
     */
    public function update(Cfp $cfp, ?string $fetchHash): string
    {
        if ($fetchHash === null || $fetchHash === '') {
            throw InvalidField::noHash();
        }
        $oldValues = $this->select($fetchHash);
        if ($oldValues->count() !== 1) {
            throw CfpNotFound::none();
        }
        $old = $oldValues->current();

        $cfp->setTags(array_values(array_unique(
            array_merge($old->getTags(), $cfp->getTags())
        )));
        $cfp->setSource(array_values(array_unique(
            array_merge($old->getSource(), $cfp->getSource())
        )));
        if ($cfp->getDateCfpStart()->getTimestamp() < 100000) {
            $cfp->setDateCfpStart($old->getDateCfpStart());
        }

        $new = $this->toRow($cfp);
        if ($new == $this->toRow($old)) {
            return $cfp->getHash();
        }
        $new['last_update'] = self::now();

        $assignments = array_map(
            static fn (string $column): string => $column . ' = :' . $column,
            array_keys($new)
        );
        $statement = $this->pdo->prepare(
            'UPDATE cfp SET ' . implode(', ', $assignments)
            . ' WHERE hash = :fetch_hash'
        );

        $statement->execute($new + ['fetch_hash' => $fetchHash]);

        return $cfp->getHash();
    }

    public function select(?string $hash = null): CfpList
    {
        $statement = 'SELECT * FROM cfp';
        $values = [];
        if ($hash !== null) {
            $statement .= ' WHERE hash = :hash';
            $values['hash'] = $hash;
        }

        return $this->fetchList($statement, $values);
    }

    public function delete(string $hash): bool
    {
        return $this->pdo
            ->prepare('DELETE FROM cfp WHERE hash = :hash')
            ->execute(['hash' => $hash]);
    }

    /**
     * CfPs whose CfP is open at the given time (default: now), sorted by
     * CfP end.
     */
    public function getCurrent(?DateTimeInterface $date = null): CfpList
    {
        $now = $date ?? new DateTimeImmutable();

        return $this->filterAll(static fn (Cfp $cfp): bool =>
            $cfp->getDateCfpStart() < $now && $cfp->getDateCfpEnd() > $now);
    }

    /**
     * Search with query parameters, e.g.
     * ?date_cfp_end=2026-12-01&date_cfp_end_compare[]=>
     *
     * Several values for one field are combined with AND. Results are
     * sorted by CfP end.
     *
     * @param array<mixed> $parameters
     */
    public function search(array $parameters): CfpList
    {
        $conditions = [];
        foreach ($parameters as $field => $value) {
            if (! is_string($field)) {
                continue;
            }
            $items = is_array($value) ? $value : [$value];
            $compares = $parameters[$field . '_compare'] ?? [];
            $compares = is_array($compares) ? $compares : [$compares];

            foreach ($items as $index => $item) {
                if (! is_scalar($item)) {
                    continue;
                }
                $condition = self::condition(
                    $field,
                    (string) $item,
                    $compares[$index] ?? '='
                );
                if ($condition !== null) {
                    $conditions[] = $condition;
                }
            }
        }

        if ($conditions === []) {
            throw CfpNotFound::none();
        }

        return $this->filterAll(static function (Cfp $cfp) use (
            $conditions
        ): bool {
            foreach ($conditions as $condition) {
                if (! $condition($cfp)) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * @return (callable(Cfp): bool)|null
     */
    private static function condition(
        string $field,
        string $value,
        mixed $compare
    ): ?callable {
        if (in_array($field, self::TEXT_FIELDS, true)) {
            return static fn (Cfp $cfp): bool =>
                self::textValue($cfp, $field) === $value;
        }

        if (in_array($field, self::NUMBER_FIELDS, true)) {
            return static fn (Cfp $cfp): bool =>
                self::numberValue($cfp, $field) === (float) $value;
        }

        if (! in_array($field, self::DATE_FIELDS, true)) {
            return null;
        }

        $date = new DateTimeImmutable($value);
        $compare = in_array($compare, self::COMPARATORS, true)
            ? $compare
            : '=';

        return static function (Cfp $cfp) use (
            $field,
            $date,
            $compare
        ): bool {
            $own = self::dateValue($cfp, $field);

            return match ($compare) {
                '<' => $own < $date,
                '>' => $own > $date,
                '<>' => $own != $date,
                default => $own == $date,
            };
        };
    }

    private static function textValue(Cfp $cfp, string $field): string
    {
        return $field === 'tags'
            ? implode(',', $cfp->getTags())
            : $cfp->getName();
    }

    private static function numberValue(Cfp $cfp, string $field): ?float
    {
        return $field === 'latitude'
            ? $cfp->getLatitude()
            : $cfp->getLongitude();
    }

    private static function dateValue(
        Cfp $cfp,
        string $field
    ): DateTimeImmutable {
        return match ($field) {
            'date_cfp_start' => $cfp->getDateCfpStart(),
            'date_event_end' => $cfp->getDateEventEnd(),
            'date_event_start' => $cfp->getDateEventStart(),
            default => $cfp->getDateCfpEnd(),
        };
    }

    /**
     * Loads all CfPs, keeps the matching ones and sorts them by CfP end.
     *
     * @param callable(Cfp): bool $matches
     */
    private function filterAll(callable $matches): CfpList
    {
        $statement = $this->pdo->prepare('SELECT * FROM cfp');
        $statement->execute();

        $cfps = array_values(array_filter(
            array_map($this->fromRow(...), self::rows($statement)),
            $matches
        ));
        usort(
            $cfps,
            static fn (Cfp $a, Cfp $b): int =>
                $a->getDateCfpEnd() <=> $b->getDateCfpEnd()
        );

        $list = new CfpList();
        foreach ($cfps as $cfp) {
            $list->add($cfp);
        }

        if ($list->count() < 1) {
            throw CfpNotFound::none();
        }

        return $list;
    }

    /**
     * @param array<string, string> $values
     */
    private function fetchList(string $sql, array $values): CfpList
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($values);

        $list = new CfpList();
        foreach (self::rows($statement) as $row) {
            $list->add($this->fromRow($row));
        }

        if ($list->count() < 1) {
            throw CfpNotFound::none();
        }

        return $list;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(PDOStatement $statement): array
    {
        $rows = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @return array{
     *     hash: string,
     *     name: string,
     *     uri: string,
     *     event_uri: string,
     *     icon_uri: ?string,
     *     description: ?string,
     *     location: ?string,
     *     latitude: ?float,
     *     longitude: ?float,
     *     timezone: string,
     *     cfp_start_date: string,
     *     cfp_start_time: string,
     *     cfp_end_date: string,
     *     cfp_end_time: string,
     *     event_start_date: string,
     *     event_start_time: string,
     *     event_end_date: string,
     *     event_end_time: string,
     *     tags: string,
     *     source: string,
     * }
     */
    private function toRow(Cfp $cfp): array
    {
        $zone = $cfp->getTimezone();

        return [
            'hash'             => $cfp->getHash(),
            'name'             => $cfp->getName(),
            'uri'              => $cfp->getUri(),
            'event_uri'        => $cfp->getEventUri(),
            'icon_uri'         => $cfp->getIconUri(),
            'description'      => $cfp->getDescription(),
            'location'         => $cfp->getLocation(),
            'latitude'         => $cfp->getLatitude(),
            'longitude'        => $cfp->getLongitude(),
            'timezone'         => $cfp->getTimezone()->getName(),
            'cfp_start_date'   => self::localDate(
                $cfp->getDateCfpStart(),
                $zone
            ),
            'cfp_start_time'   => self::localTime(
                $cfp->getDateCfpStart(),
                $zone
            ),
            'cfp_end_date'     => self::localDate(
                $cfp->getDateCfpEnd(),
                $zone
            ),
            'cfp_end_time'     => self::localTime(
                $cfp->getDateCfpEnd(),
                $zone
            ),
            'event_start_date' => self::localDate(
                $cfp->getDateEventStart(),
                $zone
            ),
            'event_start_time' => self::localTime(
                $cfp->getDateEventStart(),
                $zone
            ),
            'event_end_date'   => self::localDate(
                $cfp->getDateEventEnd(),
                $zone
            ),
            'event_end_time'   => self::localTime(
                $cfp->getDateEventEnd(),
                $zone
            ),
            'tags'             => implode(',', $cfp->getTags()),
            'source'           => implode(',', array_filter(
                array_unique($cfp->getSource()),
                static fn (string $source): bool => $source !== '',
            )),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fromRow(array $row): Cfp
    {
        $cfp = new Cfp();
        $cfp->setName(self::text($row, 'name'));
        $cfp->setUri(self::text($row, 'uri'));
        $cfp->setEventUri(self::text($row, 'event_uri'));
        $cfp->setIconUri(self::nullableText($row, 'icon_uri'));
        $cfp->setDescription(self::nullableText($row, 'description'));
        $cfp->setLocation(self::nullableText($row, 'location'));
        $cfp->setLatitude(self::nullableFloat($row, 'latitude'));
        $cfp->setLongitude(self::nullableFloat($row, 'longitude'));
        $zone = new DateTimeZone(self::text($row, 'timezone') ?: 'UTC');
        $cfp->setTimezone($zone);
        $cfp->setDateCfpStart(self::local($row, 'cfp_start', $zone));
        $cfp->setDateCfpEnd(self::local($row, 'cfp_end', $zone));
        $cfp->setDateEventStart(
            self::local($row, 'event_start', $zone)
        );
        $cfp->setDateEventEnd(self::local($row, 'event_end', $zone));
        $cfp->setTags(self::list($row, 'tags'));
        $cfp->setSource(self::list($row, 'source'));
        $cfp->setLastUpdated(new DateTimeImmutable(
            self::text($row, 'last_update') ?: '@0'
        ));

        return $cfp;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function text(array $row, string $key): string
    {
        return self::nullableText($row, $key) ?? '';
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function nullableText(array $row, string $key): ?string
    {
        $value = $row[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function nullableFloat(array $row, string $key): ?float
    {
        $value = $row[$key] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * Local date and time in the CfP's timezone, from <prefix>_date and
     * <prefix>_time.
     *
     * @param array<string, mixed> $row
     */
    private static function local(
        array $row,
        string $prefix,
        DateTimeZone $zone
    ): DateTimeImmutable {
        return new DateTimeImmutable(
            self::text($row, $prefix . '_date') . ' '
            . self::text($row, $prefix . '_time'),
            $zone
        );
    }

    /**
     * @param array<string, mixed> $row
     * @return list<string>
     */
    private static function list(array $row, string $key): array
    {
        $value = self::text($row, $key);

        return $value === '' ? [] : explode(',', $value);
    }

    private static function localDate(
        DateTimeImmutable $date,
        DateTimeZone $zone
    ): string {
        return $date->setTimezone($zone)->format('Y-m-d');
    }

    private static function localTime(
        DateTimeImmutable $date,
        DateTimeZone $zone
    ): string {
        // Minutes are enough; seconds are dropped.
        return $date->setTimezone($zone)->format('H:i');
    }

    /**
     * last_update: a past moment, so UTC is fine here.
     */
    private static function now(): string
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'))
            ->format('c');
    }
}
