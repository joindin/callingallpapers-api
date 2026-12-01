<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Entity;

use Callingallpapers\Api\Entity\Cfp;
use Callingallpapers\Api\Entity\CfpList;
use Callingallpapers\Api\Entity\CfpListMapper;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CfpListMapperTest extends TestCase
{
    #[Test]
    public function mapsAllFieldsWithDatesInTheTimezoneOfTheCfp(): void
    {
        $cfp = new Cfp();
        $cfp->setName('name');
        $cfp->setUri('http://cfp.example.com');
        $cfp->setEventUri('http://example.com');
        $cfp->setIconUri('http://example.com/icon.png');
        $cfp->setDescription('description');
        $cfp->setLocation('location');
        $cfp->setLatitude(50.0);
        $cfp->setLongitude(8.0);
        $cfp->setTimezone('Europe/Berlin');
        $cfp->setDateCfpStart(new DateTimeImmutable('2026-01-01T11:00:00Z'));
        $cfp->setDateCfpEnd(new DateTimeImmutable('2026-02-01T11:00:00Z'));
        $cfp->setDateEventStart(
            new DateTimeImmutable('2026-06-01T08:00:00Z')
        );
        $cfp->setDateEventEnd(new DateTimeImmutable('2026-06-02T16:00:00Z'));
        $cfp->setLastUpdated(new DateTimeImmutable('2026-01-02T00:00:00Z'));
        $cfp->setTags(['php', 'php', 'web']);
        $cfp->setSource(['joind.in', '', 'joind.in', 'confs.tech']);

        $list = new CfpList();
        $list->add($cfp);

        self::assertSame([
            'cfps' => [[
                'name'           => 'name',
                'uri'            => 'http://cfp.example.com',
                'dateCfpStart'   => '2026-01-01T12:00:00+01:00',
                'dateCfpEnd'     => '2026-02-01T12:00:00+01:00',
                'location'       => 'location',
                'latitude'       => 50.0,
                'longitude'      => 8.0,
                'description'    => 'description',
                'dateEventStart' => '2026-06-01T10:00:00+02:00',
                'dateEventEnd'   => '2026-06-02T18:00:00+02:00',
                'iconUri'        => 'http://example.com/icon.png',
                'eventUri'       => 'http://example.com',
                'timezone'       => 'Europe/Berlin',
                'tags'           => ['php', 'web'],
                'sources'        => ['joind.in', 'confs.tech'],
                'lastChange'     => '2026-01-02T00:00:00+00:00',
                '_rel'           => [
                    'cfp_uri' => 'v1/cfp/' . sha1('http://example.com'),
                ],
            ]],
            'meta' => ['count' => 1],
        ], new CfpListMapper()->map($list));
    }

    #[Test]
    public function mapsAnEmptyList(): void
    {
        self::assertSame(
            ['cfps' => [], 'meta' => ['count' => 0]],
            new CfpListMapper()->map(new CfpList())
        );
    }
}
