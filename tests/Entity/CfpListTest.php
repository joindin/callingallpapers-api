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

use Callingallpapers\Api\CfpSortInterface;
use Callingallpapers\Api\Entity\Cfp;
use Callingallpapers\Api\Entity\CfpList;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CfpListTest extends TestCase
{
    #[Test]
    public function addsEachCfpOnlyOnce(): void
    {
        $cfp = new Cfp();
        $list = new CfpList();
        $list->add($cfp);
        $list->add($cfp);

        self::assertCount(1, $list);
        self::assertTrue($list->has($cfp));
        self::assertFalse($list->has(new Cfp()));
    }

    #[Test]
    public function iteratesInOrderAndCanRewind(): void
    {
        $first = new Cfp();
        $second = new Cfp();
        $list = new CfpList();
        $list->add($first);
        $list->add($second);

        self::assertSame([$first, $second], iterator_to_array($list));
        self::assertCount(2, iterator_to_array($list), 'second loop');
        $list->rewind();
        self::assertSame($first, $list->current());
    }

    #[Test]
    public function sortsWithTheGivenSorter(): void
    {
        $a = new Cfp();
        $a->setName('a');
        $b = new Cfp();
        $b->setName('b');
        $list = new CfpList();
        $list->add($a);
        $list->add($b);

        $list->sort(new class implements CfpSortInterface {
            public function sort(Cfp $first, Cfp $second): int
            {
                return strcmp($second->getName(), $first->getName());
            }
        });

        self::assertSame([$b, $a], iterator_to_array($list));
    }
}
