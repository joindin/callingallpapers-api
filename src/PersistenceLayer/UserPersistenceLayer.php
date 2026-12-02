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

namespace Callingallpapers\Api\PersistenceLayer;

use PDO;
use UnexpectedValueException;

class UserPersistenceLayer
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Stores a user. Without a token a random one is created.
     *
     * @return string the user's token
     * @throws TokenExists when another user already has the token
     */
    public function add(string $name, ?string $token = null): string
    {
        $token ??= bin2hex(random_bytes(32));

        $statement = $this->pdo->prepare(
            'SELECT 1 FROM api_user WHERE token = :token'
        );
        $statement->execute(['token' => $token]);
        if ($statement->fetchColumn() !== false) {
            throw TokenExists::forUser($name);
        }

        $this->pdo->prepare(
            'INSERT INTO api_user (token, name) VALUES (:token, :name)'
        )->execute(['token' => $token, 'name' => $name]);

        return $token;
    }

    /**
     * @return string name of the user that owns the token
     */
    public function getUserForToken(string $token): string
    {
        $statement = $this->pdo->prepare(
            'SELECT name FROM api_user WHERE token = :token'
        );
        $statement->execute(['token' => $token]);

        $name = $statement->fetchColumn();
        if (! is_string($name)) {
            throw new UnexpectedValueException(
                'no user with that token found'
            );
        }

        return $name;
    }
}
