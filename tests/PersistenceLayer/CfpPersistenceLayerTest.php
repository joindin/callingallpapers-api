<?php

/**
 * Copyright (c) 2016-2016 The callingallpapers.com Developer Team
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
 * @copyright 2016-2016 The callingallpapers.com Developer Team
 * @license   http://www.opensource.org/licenses/mit-license.php MIT-License
 * @version   0.0
 * @since     16.01.2016
 * @link      https://github.com/joindin/callingallpapers-api
 */

declare(strict_types=1);

namespace CallingallpapersTest\Api\PersistenceLayer;

use Callingallpapers\Api\Entity\Cfp;
use Callingallpapers\Api\PersistenceLayer\CfpPersistenceLayer;
use Callingallpapers\Api\Problem\CfpExists;
use Callingallpapers\Api\Problem\CfpNotFound;
use Callingallpapers\Api\Problem\InvalidField;
use CallingallpapersTest\Api\Support\TestDatabase;
use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CfpPersistenceLayerTest extends TestCase
{
    private PDO $pdo;

    private CfpPersistenceLayer $cpl;

    private string $hash;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        $this->hash = TestDatabase::insertCfp($this->pdo);
        TestDatabase::insertCfp($this->pdo, [
            'hash'             => sha1('http://example.com/2015'),
            'name'             => 'cfp2',
            'event_uri'        => 'http://example.com/2015',
            'icon_uri'         => 'http://example.com/2015/icon.png',
            'location'         => 'somewhere in northamerica',
            'longitude'        => -50.0,
            'timezone'         => 'America/Toronto',
            'date_cfp_start'   => '2016-02-02 12:00',
            'date_cfp_end'     => '2016-04-02 12:00',
            'date_event_start' => '2016-05-02 12:00',
            'date_event_end'   => '2016-06-02 12:00',
        ]);
        $this->cpl = new CfpPersistenceLayer($this->pdo);
    }

    private function rowCount(): int
    {
        $result = $this->pdo->query('SELECT COUNT(*) FROM cfp');
        self::assertNotFalse($result);

        return (int) $result->fetchColumn();
    }

    private function column(string $column, string $hash): string
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . $column . ' FROM cfp WHERE hash = :hash'
        );
        $statement->execute(['hash' => $hash]);

        return (string) $statement->fetchColumn();
    }

    private static function cfp(string $eventUri): Cfp
    {
        $cfp = new Cfp();
        $cfp->setEventUri($eventUri);

        return $cfp;
    }

    #[Test]
    public function createsAnEntry(): void
    {
        $hash = $this->cpl->insert(self::cfp('http://example.com'));

        self::assertSame(sha1('http://example.com'), $hash);
        self::assertSame(3, $this->rowCount());
    }

    #[Test]
    public function storesLocalDateAndTimeInTheTimezoneOfTheCfp(): void
    {
        $cfp = self::cfp('http://example.com');
        $cfp->setTimezone('Europe/Berlin');
        // Same moment as 2026-03-01 12:00 in Berlin.
        $cfp->setDateCfpEnd(
            new DateTimeImmutable('2026-03-01T06:00:00-05:00')
        );
        $hash = $this->cpl->insert($cfp);

        self::assertSame(
            '2026-03-01',
            $this->column('cfp_end_date', $hash)
        );
        self::assertSame(
            '12:00',
            $this->column('cfp_end_time', $hash)
        );
    }

    #[Test]
    public function storesTimesInMinutes(): void
    {
        $cfp = self::cfp('http://example.com');
        $cfp->setTimezone('Europe/Berlin');
        $cfp->setDateCfpEnd(
            new DateTimeImmutable('2026-03-01T23:59:59+01:00')
        );
        $hash = $this->cpl->insert($cfp);

        self::assertSame(
            '23:59',
            $this->column('cfp_end_time', $hash)
        );
    }

    #[Test]
    public function storesLastUpdateInUtc(): void
    {
        $hash = $this->cpl->insert(self::cfp('http://example.com'));

        self::assertStringEndsWith(
            '+00:00',
            $this->column('last_update', $hash)
        );
    }

    #[Test]
    public function setsTheStartDateToNowWhenNotGiven(): void
    {
        $before = time();
        $hash = $this->cpl->insert(self::cfp('http://example.com'));
        $after = time();

        $start = new DateTimeImmutable(
            $this->column('cfp_start_date', $hash) . ' '
            . $this->column('cfp_start_time', $hash),
            new \DateTimeZone('UTC')
        )->getTimestamp();

        // Times are stored in minutes, so "now" is cut to the minute.
        self::assertSame(0, $start % 60);
        self::assertGreaterThanOrEqual($before - $before % 60, $start);
        self::assertLessThanOrEqual($after, $start);
    }

    #[Test]
    public function creatingAnEntryTwiceFails(): void
    {
        $this->cpl->insert(self::cfp('http://example.com'));

        $this->expectException(CfpExists::class);
        $this->cpl->insert(self::cfp('http://example.com'));
    }

    #[Test]
    public function selectsAllEntries(): void
    {
        self::assertCount(2, $this->cpl->select());
    }

    #[Test]
    public function selectsOneEntryWithAllFields(): void
    {
        $list = $this->cpl->select($this->hash);
        self::assertCount(1, $list);

        $cfp = $list->current();
        self::assertSame('cfp1', $cfp->getName());
        self::assertSame('http://cfp.example.com', $cfp->getUri());
        self::assertSame('http://example.com/2016', $cfp->getEventUri());
        self::assertSame(
            'http://example.com/2016/icon.png',
            $cfp->getIconUri()
        );
        self::assertSame('Bäschreibüng', $cfp->getDescription());
        self::assertSame('irgendwo im Taunus', $cfp->getLocation());
        self::assertSame(50.0, $cfp->getLatitude());
        self::assertSame(8.0, $cfp->getLongitude());
        self::assertSame('Europe/Berlin', $cfp->getTimezone()->getName());
        self::assertEquals(
            new DateTimeImmutable('2016-04-01T12:00:00+02:00'),
            $cfp->getDateCfpEnd()
        );
        self::assertSame(
            'Europe/Berlin',
            $cfp->getDateCfpEnd()->getTimezone()->getName()
        );
        self::assertSame(['cfp', 'test', 'tag'], $cfp->getTags());
        self::assertSame(['joind.in'], $cfp->getSource());
    }

    #[Test]
    public function selectingAnUnknownHashFails(): void
    {
        $this->expectException(CfpNotFound::class);
        $this->cpl->select('fg');
    }

    #[Test]
    public function removesAnEntry(): void
    {
        self::assertTrue($this->cpl->delete($this->hash));
        self::assertSame(1, $this->rowCount());
    }

    #[Test]
    public function removingAnUnknownHashKeepsAllEntries(): void
    {
        $this->cpl->delete('fa');
        self::assertSame(2, $this->rowCount());
    }

    #[Test]
    public function updatesAnEntry(): void
    {
        $newHash = $this->cpl->update(
            self::cfp('http://example.com'),
            $this->hash
        );

        self::assertSame(sha1('http://example.com'), $newHash);
        self::assertSame(2, $this->rowCount());
        self::assertCount(1, $this->cpl->select($newHash));
    }

    #[Test]
    public function updateKeepsTheStartDateWhenNotGiven(): void
    {
        $cfp = self::cfp('http://example.com/2016');
        $cfp->setTimezone('Europe/Berlin');
        $this->cpl->update($cfp, $this->hash);

        self::assertSame(
            '2016-02-01',
            $this->column('cfp_start_date', $this->hash)
        );
        self::assertSame(
            '12:00',
            $this->column('cfp_start_time', $this->hash)
        );
    }

    #[Test]
    public function changingTheTimezoneKeepsTheMomentOfTheStartDate(): void
    {
        // Stored start: 2016-02-01 12:00 in Berlin = 11:00 UTC.
        $cfp = self::cfp('http://example.com/2016');
        $cfp->setTimezone('UTC');
        $this->cpl->update($cfp, $this->hash);

        self::assertSame(
            '11:00',
            $this->column('cfp_start_time', $this->hash)
        );
        self::assertSame('UTC', $this->column('timezone', $this->hash));
    }

    #[Test]
    public function updateMergesTags(): void
    {
        $cfp = self::cfp('http://example.com');
        $cfp->setTags(['foo', 'bar', 'test']);
        $newHash = $this->cpl->update($cfp, $this->hash);

        self::assertSame(
            'cfp,test,tag,foo,bar',
            $this->column('tags', $newHash)
        );
    }

    #[Test]
    public function updateMergesSources(): void
    {
        $cfp = self::cfp('http://example.com');
        $cfp->setSource(['lanyrd.com']);
        $newHash = $this->cpl->update($cfp, $this->hash);

        self::assertSame(
            'joind.in,lanyrd.com',
            $this->column('source', $newHash)
        );
    }

    #[Test]
    public function updateWithoutChangesKeepsTheLastUpdate(): void
    {
        $cfp = $this->cpl->select($this->hash)->current();
        $this->cpl->update($cfp, $this->hash);

        self::assertSame(
            '2016-06-01T10:00:00+00:00',
            $this->column('last_update', $this->hash)
        );
    }

    #[Test]
    public function updatingAnUnknownHashFails(): void
    {
        $this->expectException(CfpNotFound::class);
        $this->cpl->update(new Cfp(), 'fg');
    }

    #[Test]
    public function updatingWithoutHashFails(): void
    {
        $this->expectException(InvalidField::class);
        $this->cpl->update(new Cfp(), null);
    }

    #[Test]
    public function listsOnlyOpenCfpsOrderedByEndDate(): void
    {
        TestDatabase::insertCfp($this->pdo, [
            'hash'           => 'later',
            'name'           => 'later',
            'date_cfp_start' => '2026-01-01 00:00',
            'date_cfp_end'   => '2026-03-01 00:00',
        ]);
        TestDatabase::insertCfp($this->pdo, [
            'hash'           => 'sooner',
            'name'           => 'sooner',
            'date_cfp_start' => '2026-01-01 00:00',
            'date_cfp_end'   => '2026-02-01 00:00',
        ]);

        $list = $this->cpl->getCurrent(
            new DateTimeImmutable('2026-01-15T00:00:00+00:00')
        );

        self::assertSame(
            ['sooner', 'later'],
            array_map(
                static fn (Cfp $cfp): string => $cfp->getName(),
                iterator_to_array($list)
            )
        );
    }

    #[Test]
    public function comparesOpenCfpsAcrossTimezones(): void
    {
        // 23:30 in Toronto is 04:30 UTC on the next day: still open.
        TestDatabase::insertCfp($this->pdo, [
            'hash'           => 'toronto',
            'name'           => 'toronto',
            'timezone'       => 'America/Toronto',
            'date_cfp_start' => '2026-01-01 00:00',
            'date_cfp_end'   => '2026-01-15 23:30',
        ]);
        // 00:30 in Berlin is 23:30 UTC on the day before: already closed,
        // although its local text is "later" than Toronto's.
        TestDatabase::insertCfp($this->pdo, [
            'hash'           => 'berlin',
            'name'           => 'berlin',
            'timezone'       => 'Europe/Berlin',
            'date_cfp_start' => '2026-01-01 00:00',
            'date_cfp_end'   => '2026-01-16 00:30',
        ]);

        $list = $this->cpl->getCurrent(
            new DateTimeImmutable('2026-01-16T00:00:00+00:00')
        );

        self::assertSame(
            ['toronto'],
            array_map(
                static fn (Cfp $cfp): string => $cfp->getName(),
                iterator_to_array($list)
            )
        );
    }

    #[Test]
    public function sortsByTheMomentTheCfpEnds(): void
    {
        TestDatabase::insertCfp($this->pdo, [
            'hash'         => 'auckland',
            'name'         => 'cfp1',
            'timezone'     => 'Pacific/Auckland',
            // 2016-04-01 12:00 in Auckland is 23:00 UTC the day before.
            'date_cfp_end' => '2016-04-01 12:00',
        ]);

        $list = $this->cpl->search(['name' => 'cfp1']);

        self::assertSame(
            ['Pacific/Auckland', 'Europe/Berlin'],
            array_map(
                static fn (Cfp $cfp): string => $cfp->getTimezone()->getName(),
                iterator_to_array($list)
            )
        );
    }

    #[Test]
    public function withoutOpenCfpsTheListFails(): void
    {
        $this->expectException(CfpNotFound::class);
        $this->cpl->getCurrent(new DateTimeImmutable('2030-01-01'));
    }

    #[Test]
    public function searchesByName(): void
    {
        $list = $this->cpl->search(['name' => 'cfp2']);

        self::assertCount(1, $list);
        self::assertSame('cfp2', $list->current()->getName());
    }

    #[Test]
    public function searchesByDateWithComparison(): void
    {
        $list = $this->cpl->search([
            'date_cfp_end' => ['2016-04-02T00:00:00+00:00'],
            'date_cfp_end_compare' => ['>'],
        ]);

        self::assertCount(1, $list);
        self::assertSame('cfp2', $list->current()->getName());
    }

    #[Test]
    public function searchCombinesSeveralValuesWithAnd(): void
    {
        $list = $this->cpl->search([
            'date_cfp_end' => ['2016-01-01', '2016-04-02'],
            'date_cfp_end_compare' => ['>', '<'],
        ]);

        self::assertCount(1, $list);
        self::assertSame('cfp1', $list->current()->getName());
    }

    #[Test]
    public function searchIgnoresUnknownComparators(): void
    {
        $this->expectException(CfpNotFound::class);
        $this->cpl->search([
            'date_cfp_end' => ['2016-04-02T00:00:00+00:00'],
            'date_cfp_end_compare' => ['; DROP TABLE cfp'],
        ]);
    }

    #[Test]
    public function searchWithoutKnownFieldsFails(): void
    {
        $this->expectException(CfpNotFound::class);
        $this->cpl->search(['unknown' => 'x']);
    }
}
