<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Support;

use Callingallpapers\Api\Entity\Cfp;
use Callingallpapers\Api\Entity\CfpList;
use DateTimeImmutable;

final class Cfps
{
    public static function one(): Cfp
    {
        $cfp = new Cfp();
        $cfp->setName('PHP Conference');
        $cfp->setUri('https://cfp.example.com');
        $cfp->setEventUri('https://example.com');
        $cfp->setDescription('A <b>great</b> event');
        $cfp->setLocation('Frankfurt');
        $cfp->setLatitude(50.1109221);
        $cfp->setLongitude(8.6821267);
        $cfp->setTimezone('Europe/Berlin');
        $cfp->setDateCfpStart(new DateTimeImmutable('2026-01-01T11:00:00Z'));
        $cfp->setDateCfpEnd(new DateTimeImmutable('2026-02-01T11:00:00Z'));
        $cfp->setDateEventStart(
            new DateTimeImmutable('2026-06-01T08:00:00Z')
        );
        $cfp->setDateEventEnd(new DateTimeImmutable('2026-06-02T16:00:00Z'));
        $cfp->setLastUpdated(new DateTimeImmutable('2026-01-02T00:00:00Z'));
        $cfp->setTags(['php']);

        return $cfp;
    }

    public static function list(Cfp ...$cfps): CfpList
    {
        $list = new CfpList();
        foreach ($cfps as $cfp) {
            $list->add($cfp);
        }

        return $list;
    }
}
