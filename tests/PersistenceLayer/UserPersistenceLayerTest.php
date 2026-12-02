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

namespace CallingallpapersTest\Api\PersistenceLayer;

use Callingallpapers\Api\PersistenceLayer\TokenExists;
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

    #[Test]
    public function addsAUserWithAGivenToken(): void
    {
        $users = new UserPersistenceLayer(TestDatabase::create());

        self::assertSame('old-token', $users->add('cli', 'old-token'));
        self::assertSame('cli', $users->getUserForToken('old-token'));
    }

    #[Test]
    public function createsARandomTokenWhenNoneIsGiven(): void
    {
        $users = new UserPersistenceLayer(TestDatabase::create());

        $first = $users->add('first');
        $second = $users->add('second');

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $first);
        self::assertNotSame($first, $second);
        self::assertSame('first', $users->getUserForToken($first));
    }

    #[Test]
    public function refusesATokenThatIsTaken(): void
    {
        $users = new UserPersistenceLayer(TestDatabase::create());

        try {
            $users->add('other', TestDatabase::TOKEN);
            self::fail('Expected TokenExists');
        } catch (TokenExists $e) {
            self::assertSame(
                'Cannot add other: another user already has this token.',
                $e->getMessage()
            );
        }
        self::assertSame(
            'tester',
            $users->getUserForToken(TestDatabase::TOKEN)
        );
    }
}
