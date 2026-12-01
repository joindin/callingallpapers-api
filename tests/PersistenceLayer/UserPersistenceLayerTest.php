<?php

declare(strict_types=1);

namespace CallingallpapersTest\Api\PersistenceLayer;

use Callingallpapers\Api\PersistenceLayer\UserPersistenceLayer;
use CallingallpapersTest\Api\Support\TestDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class UserPersistenceLayerTest extends TestCase
{
    #[Test]
    public function findsTheUserForAToken(): void
    {
        $users = new UserPersistenceLayer(TestDatabase::create());

        self::assertSame(
            'tester',
            $users->getUserForToken(TestDatabase::TOKEN)
        );
    }

    #[Test]
    public function failsForAnUnknownToken(): void
    {
        $users = new UserPersistenceLayer(TestDatabase::create());

        $this->expectException(UnexpectedValueException::class);
        $users->getUserForToken('unknown');
    }
}
