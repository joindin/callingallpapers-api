<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\Entity;

use Callingallpapers\Api\Entity\Cfp;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CfpTest extends TestCase
{
    #[Test]
    public function setEventUriTrimsTrailingSlash(): void
    {
        $uri = 'https://some/uri';

        $cfp = new Cfp();
        $cfp->setEventUri($uri . '/');

        self::assertSame($uri, $cfp->getEventUri());
    }

    #[Test]
    public function addingASourceActuallyWorks(): void
    {
        $cfp = new Cfp();

        self::assertSame([], $cfp->getSource());

        $cfp->addSource('foo');
        self::assertSame(['foo'], $cfp->getSource());

        $cfp->addSource('bar');
        self::assertSame(['foo', 'bar'], $cfp->getSource());

        $cfp->addSource('foo');
        self::assertSame(['foo', 'bar'], $cfp->getSource());
    }

    #[Test]
    public function hashIsTheSha1OfTheEventUri(): void
    {
        $cfp = new Cfp();
        $cfp->setEventUri('http://example.com');

        self::assertSame(sha1('http://example.com'), $cfp->getHash());
        self::assertSame($cfp->getHash(), $cfp->getId());
    }

    #[Test]
    public function timezoneCanBeSetAsString(): void
    {
        $cfp = new Cfp();
        $cfp->setTimezone('Europe/Berlin');

        self::assertSame('Europe/Berlin', $cfp->getTimezone()->getName());
    }

    #[Test]
    public function mutableDatesAreStoredAsImmutable(): void
    {
        $date = new \DateTime('2026-01-01T00:00:00+00:00');
        $cfp = new Cfp();
        $cfp->setDateCfpEnd($date);
        $date->modify('+1 day');

        self::assertEquals(
            new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
            $cfp->getDateCfpEnd()
        );
    }
}
