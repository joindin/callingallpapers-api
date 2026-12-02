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

namespace CallingallpapersTest\Api\Problem;

use Callingallpapers\Api\Problem\CfpExists;
use Callingallpapers\Api\Problem\CfpNotFound;
use Callingallpapers\Api\Problem\EventUriUnreachable;
use Callingallpapers\Api\Problem\InternalError;
use Callingallpapers\Api\Problem\InvalidField;
use Callingallpapers\Api\Problem\MethodNotAllowed;
use Callingallpapers\Api\Problem\MissingFields;
use Callingallpapers\Api\Problem\Problem;
use Callingallpapers\Api\Problem\RouteNotFound;
use Callingallpapers\Api\Problem\Unauthorized;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProblemTest extends TestCase
{
    #[Test]
    #[DataProvider('provideProblems')]
    public function describesTheProblem(
        Problem $problem,
        string $type,
        string $title,
        int $status,
        string $detail
    ): void {
        self::assertSame($type, $problem->type());
        self::assertSame($title, $problem->title());
        self::assertSame($status, $problem->status());
        self::assertSame($detail, $problem->detail());
    }

    /**
     * @return array<string, array{Problem, string, string, int, string}>
     */
    public static function provideProblems(): array
    {
        $cause = new Exception('timeout');

        return [
            'route' => [RouteNotFound::forRequest(), 'route-not-found',
                'Route not found', 404, 'Not Found'],
            'method' => [
                MethodNotAllowed::forAllowedMethods(['GET', 'POST']),
                'method-not-allowed', 'Method not allowed', 405,
                'Method must be one of: GET, POST'],
            'no token' => [Unauthorized::noToken(), 'unauthorized',
                'Unauthorized', 401, 'No Access-Token provided'],
            'bad token' => [Unauthorized::invalidToken(), 'unauthorized',
                'Unauthorized', 401, 'Invalid Access-Token provided'],
            'not found' => [CfpNotFound::none(), 'cfp-not-found',
                'CfP not found', 404, 'No CFPs found'],
            'exists' => [CfpExists::forEventUri('https://e.com'),
                'cfp-exists', 'CfP exists', 400,
                'There is already a CFP with URL "https://e.com".'],
            'missing' => [MissingFields::named(['name', 'uri']),
                'missing-fields', 'Missing fields', 400,
                'The following fields are missing: "name, uri"'],
            'date' => [InvalidField::invalidDate('soon', $cause),
                'invalid-field', 'Invalid field', 400,
                'Invalid date: soon'],
            'timezone' => [InvalidField::unknownTimezone('foo', $cause),
                'invalid-field', 'Invalid field', 400,
                'Unknown timezone: foo'],
            'latitude' => [InvalidField::latitudeOutOfRange(91.0),
                'invalid-field', 'Invalid field', 400,
                'latitude has to be within a range of -90.0 to 90.0 '
                . 'but is 91.000000'],
            'longitude' => [InvalidField::longitudeOutOfRange(181.0),
                'invalid-field', 'Invalid field', 400,
                'longitude has to be within a range of -180.0 to 180.0 '
                . 'but is 181.000000'],
            'body' => [InvalidField::bodyNotAnArray(), 'invalid-field',
                'Invalid field', 400, 'Expected array'],
            'hash' => [InvalidField::noHash(), 'invalid-field',
                'Invalid field', 400, 'No Hash given'],
            'event uri' => [EventUriUnreachable::because($cause),
                'event-uri-unreachable', 'Event URI unreachable', 400,
                'Event-URI could not be verified: timeout'],
            'internal' => [InternalError::unexpected($cause),
                'internal-error', 'Internal error', 500,
                'An unexpected error occurred.'],
        ];
    }

    #[Test]
    public function methodNotAllowedSendsTheAllowHeader(): void
    {
        self::assertSame(
            ['Allow' => 'GET, PUT'],
            MethodNotAllowed::forAllowedMethods(['GET', 'PUT'])->headers()
        );
    }

    #[Test]
    public function keepsTheCause(): void
    {
        $cause = new Exception('db down');

        self::assertSame(
            $cause,
            InternalError::unexpected($cause)->getPrevious()
        );
    }
}
