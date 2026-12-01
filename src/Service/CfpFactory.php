<?php
/**
 * Copyright (c) 2016-2016} Andreas Heigl<andreas@heigl.org>
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 *
 * @author    Andreas Heigl<andreas@heigl.org>
 * @copyright 2016-2016 Andreas Heigl
 * @license   http://www.opensource.org/licenses/mit-license.php MIT-License
 * @version   0.0
 * @since     18.02.2016
 * @link      http://github.com/heiglandreas/callingallpapers
 */

declare(strict_types=1);

namespace Callingallpapers\Api\Service;

use Callingallpapers\Api\Entity\Cfp;
use Callingallpapers\Api\Problem\EventUriUnreachable;
use Callingallpapers\Api\Problem\InvalidField;
use Callingallpapers\Api\Problem\MissingFields;
use DateTimeImmutable;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\TransferStats;
use OpenApi\Attributes as OA;
use Throwable;

/**
 * Builds a Cfp from request data. Text is stored unchanged; escaping is
 * done on output.
 */
#[OA\Schema(
    schema: 'CfpInput',
    required: ['name', 'dateCfpEnd', 'uri', 'eventUri', 'timezone'],
    properties: [
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(
            property: 'dateCfpStart',
            description: 'Default: now',
            type: 'string',
            format: 'date-time',
        ),
        new OA\Property(
            property: 'dateCfpEnd',
            type: 'string',
            format: 'date-time',
        ),
        new OA\Property(
            property: 'timezone',
            description: 'Dates are stored as local time in this zone',
            oneOf: [
                new OA\Schema(type: 'string', example: 'Europe/Berlin'),
                new OA\Schema(
                    required: ['timezone'],
                    properties: [
                        new OA\Property(property: 'timezone', type: 'string'),
                    ],
                    type: 'object',
                ),
            ],
        ),
        new OA\Property(
            property: 'uri',
            description: 'Where to submit a talk',
            type: 'string',
            format: 'uri',
        ),
        new OA\Property(
            property: 'eventUri',
            description: 'Must be reachable; identifies the CfP',
            type: 'string',
            format: 'uri',
        ),
        new OA\Property(
            property: 'dateEventStart',
            type: 'string',
            format: 'date-time',
        ),
        new OA\Property(
            property: 'dateEventEnd',
            type: 'string',
            format: 'date-time',
        ),
        new OA\Property(property: 'iconUri', type: 'string', format: 'uri'),
        new OA\Property(property: 'description', type: 'string'),
        new OA\Property(property: 'location', type: 'string'),
        new OA\Property(
            property: 'latitude',
            type: 'number',
            maximum: 90,
            minimum: -90,
        ),
        new OA\Property(
            property: 'longitude',
            type: 'number',
            maximum: 180,
            minimum: -180,
        ),
        new OA\Property(
            property: 'tags',
            type: 'array',
            items: new OA\Items(type: 'string'),
        ),
        new OA\Property(
            property: 'source',
            description: 'Where the CfP was found, e.g. joind.in',
            type: 'string',
        ),
    ],
    type: 'object',
)]
class CfpFactory
{
    private const array REQUIRED_FIELDS = [
        'name',
        'dateCfpEnd',
        'uri',
        'eventUri',
        'timezone',
    ];

    /**
     * @param array<mixed> $params
     */
    public function createCfp(array $params, ClientInterface $client): Cfp
    {
        $missingFields = array_filter(
            self::REQUIRED_FIELDS,
            static fn (string $field): bool => ! isset($params[$field]),
        );

        if ($missingFields !== []) {
            throw MissingFields::named(array_values($missingFields));
        }
        $cfp = new Cfp();

        self::setName($cfp, $params);
        self::setDateCfpStart($cfp, $params);
        self::setDateCfpEnd($cfp, $params);
        self::setTimezone($cfp, $params);
        self::setUri($cfp, $params);
        self::setEventUri($cfp, $params, $client);
        self::setDateEventStart($cfp, $params);
        self::setDateEventEnd($cfp, $params);
        self::setIconUri($cfp, $params);
        self::setDescription($cfp, $params);
        self::setLocation($cfp, $params);
        self::setGeolocation($cfp, $params);
        self::setTags($cfp, $params);
        self::setSource($cfp, $params);

        return $cfp;
    }

    /**
     * @param array<mixed> $array
     */
    public static function setName(Cfp $cfp, array $array): void
    {
        $name = self::string($array, 'name');
        if ($name === null) {
            throw MissingFields::named(['name']);
        }
        $cfp->setName($name);
    }

    /**
     * @param array<mixed> $array
     */
    public static function setDateCfpStart(Cfp $cfp, array $array): void
    {
        $cfp->setDateCfpStart(self::date(
            self::string($array, 'dateCfpStart') ?? '@0'
        ));
    }

    /**
     * @param array<mixed> $array
     */
    public static function setDateCfpEnd(Cfp $cfp, array $array): void
    {
        $date = self::string($array, 'dateCfpEnd');
        if ($date === null) {
            throw MissingFields::named(['dateCfpEnd']);
        }
        $cfp->setDateCfpEnd(self::date($date));
    }

    /**
     * Accepts "Europe/Berlin" or ["timezone" => "Europe/Berlin"].
     *
     * @param array<mixed> $array
     */
    public static function setTimezone(Cfp $cfp, array $array): void
    {
        $value = $array['timezone'] ?? null;
        if (is_array($value)) {
            $value = $value['timezone'] ?? null;
        }
        if (! is_string($value)) {
            throw MissingFields::named(['timezone']);
        }

        try {
            $cfp->setTimezone($value);
        } catch (Throwable $e) {
            throw InvalidField::unknownTimezone($value, $e);
        }
    }

    /**
     * @param array<mixed> $array
     */
    public static function setUri(Cfp $cfp, array $array): void
    {
        $uri = self::string($array, 'uri');
        if ($uri === null) {
            throw MissingFields::named(['uri']);
        }

        $cfp->setUri(self::url($uri) ?? '');
    }

    /**
     * Follows redirects and stores the final URI without query string.
     *
     * @param array<mixed> $array
     */
    public static function setEventUri(
        Cfp $cfp,
        array $array,
        ClientInterface $client
    ): void {
        $eventUri = self::string($array, 'eventUri');
        if ($eventUri === null) {
            throw MissingFields::named(['eventUri']);
        }

        $uri = '';
        try {
            $client->request('GET', $eventUri, [
                'on_stats' => static function (TransferStats $stats) use (
                    &$uri
                ): void {
                    $uri = (string) $stats->getEffectiveUri();
                },
            ]);
        } catch (Throwable $e) {
            throw EventUriUnreachable::because($e);
        }

        $pos = strpos($uri, '?');
        if ($pos !== false) {
            $uri = substr($uri, 0, $pos);
        }

        $cfp->setEventUri(self::url($uri) ?? '');
    }

    /**
     * @param array<mixed> $array
     */
    public static function setDateEventStart(Cfp $cfp, array $array): void
    {
        $cfp->setDateEventStart(self::date(
            self::string($array, 'dateEventStart')
            ?? '0000-00-00 00:00:00+00:00'
        ));
    }

    /**
     * @param array<mixed> $array
     */
    public static function setDateEventEnd(Cfp $cfp, array $array): void
    {
        $cfp->setDateEventEnd(self::date(
            self::string($array, 'dateEventEnd')
            ?? '0000-00-00 00:00:00+00:00'
        ));
    }

    /**
     * @param array<mixed> $array
     */
    public static function setIconUri(Cfp $cfp, array $array): void
    {
        $iconUri = self::string($array, 'iconUri');
        if ($iconUri === null) {
            return;
        }

        $cfp->setIconUri(self::url($iconUri) ?? '');
    }

    /**
     * @param array<mixed> $array
     */
    public static function setDescription(Cfp $cfp, array $array): void
    {
        $description = self::string($array, 'description');
        if ($description === null) {
            return;
        }

        $cfp->setDescription($description);
    }

    /**
     * @param array<mixed> $array
     */
    public static function setLocation(Cfp $cfp, array $array): void
    {
        $location = self::string($array, 'location');
        if ($location === null) {
            return;
        }

        $cfp->setLocation($location);
    }

    /**
     * @param array<mixed> $array
     */
    public static function setGeolocation(Cfp $cfp, array $array): void
    {
        $latitude = self::string($array, 'latitude');
        $longitude = self::string($array, 'longitude');
        if ($latitude === null || $longitude === null) {
            return;
        }

        $latitude  = self::float($latitude);
        $longitude = self::float($longitude);

        if ($latitude > 90 || $latitude < -90) {
            throw InvalidField::latitudeOutOfRange($latitude);
        }

        if ($longitude > 180 || $longitude < -180) {
            throw InvalidField::longitudeOutOfRange($longitude);
        }

        $cfp->setLatitude($latitude);
        $cfp->setLongitude($longitude);
    }

    /**
     * @param array<mixed> $array
     */
    public static function setTags(Cfp $cfp, array $array): void
    {
        $tags = $array['tags'] ?? null;
        if (! is_array($tags)) {
            return;
        }

        $cfp->setTags(array_values(array_map(
            static fn (mixed $tag): string =>
                is_scalar($tag) ? (string) $tag : '',
            $tags
        )));
    }

    /**
     * @param array<mixed> $array
     */
    public static function setSource(Cfp $cfp, array $array): void
    {
        $source = self::string($array, 'source');
        if ($source === null) {
            return;
        }

        $cfp->addSource($source);
    }

    /**
     * @param array<mixed> $array
     */
    private static function string(array $array, string $key): ?string
    {
        $value = $array[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    private static function url(string $value): ?string
    {
        $url = filter_var($value, FILTER_VALIDATE_URL);

        return is_string($url) ? $url : null;
    }

    private static function float(string $value): float
    {
        return (float) filter_var(
            $value,
            FILTER_SANITIZE_NUMBER_FLOAT,
            FILTER_FLAG_ALLOW_FRACTION
        );
    }

    private static function date(string $value): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($value);
        } catch (Throwable $e) {
            throw InvalidField::invalidDate($value, $e);
        }
    }
}
