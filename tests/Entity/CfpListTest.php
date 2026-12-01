<?php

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
