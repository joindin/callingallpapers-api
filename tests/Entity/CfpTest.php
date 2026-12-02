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
