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
