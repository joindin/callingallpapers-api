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
 * @since     16.01.2016
 * @link      http://github.com/heiglandreas/callingallpapers
 */

declare(strict_types=1);

namespace Callingallpapers\Api\Entity;

use OpenApi\Attributes as OA;

/**
 * Turns a CfpList into the array the JSON and HTML output show.
 *
 * Dates are shown in the timezone of the CfP.
 *
 * @phpstan-type CfpItem array{
 *     name: string,
 *     uri: string,
 *     dateCfpStart: string,
 *     dateCfpEnd: string,
 *     location: ?string,
 *     latitude: ?float,
 *     longitude: ?float,
 *     description: ?string,
 *     dateEventStart: string,
 *     dateEventEnd: string,
 *     iconUri: ?string,
 *     eventUri: string,
 *     timezone: string,
 *     tags: list<string>,
 *     sources: list<string>,
 *     lastChange: string,
 *     _rel: array{cfp_uri: string},
 * }
 */
#[OA\Schema(
    schema: 'Cfp',
    required: [
        'name', 'uri', 'dateCfpStart', 'dateCfpEnd', 'location',
        'latitude', 'longitude', 'description', 'dateEventStart',
        'dateEventEnd', 'iconUri', 'eventUri', 'timezone', 'tags',
        'sources', 'lastChange', '_rel',
    ],
    properties: [
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(
            property: 'uri',
            description: 'Where to submit a talk',
            type: 'string',
        ),
        new OA\Property(
            property: 'dateCfpStart',
            description: 'In the timezone of the CfP',
            type: 'string',
            format: 'date-time',
        ),
        new OA\Property(
            property: 'dateCfpEnd',
            description: 'In the timezone of the CfP',
            type: 'string',
            format: 'date-time',
        ),
        new OA\Property(property: 'location', type: ['string', 'null']),
        new OA\Property(property: 'latitude', type: ['number', 'null']),
        new OA\Property(property: 'longitude', type: ['number', 'null']),
        new OA\Property(
            property: 'description',
            type: ['string', 'null'],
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
        new OA\Property(property: 'iconUri', type: ['string', 'null']),
        new OA\Property(property: 'eventUri', type: 'string'),
        new OA\Property(
            property: 'timezone',
            type: 'string',
            example: 'Europe/Berlin',
        ),
        new OA\Property(
            property: 'tags',
            type: 'array',
            items: new OA\Items(type: 'string'),
        ),
        new OA\Property(
            property: 'sources',
            type: 'array',
            items: new OA\Items(type: 'string'),
        ),
        new OA\Property(
            property: 'lastChange',
            type: 'string',
            format: 'date-time',
        ),
        new OA\Property(
            property: '_rel',
            required: ['cfp_uri'],
            properties: [
                new OA\Property(
                    property: 'cfp_uri',
                    type: 'string',
                    example: 'v1/cfp/0123456789abcdef0123456789abcdef01234567',
                ),
            ],
            type: 'object',
        ),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'CfpList',
    required: ['cfps', 'meta'],
    properties: [
        new OA\Property(
            property: 'cfps',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Cfp'),
        ),
        new OA\Property(
            property: 'meta',
            required: ['count'],
            properties: [
                new OA\Property(property: 'count', type: 'integer'),
            ],
            type: 'object',
        ),
    ],
    type: 'object',
)]
class CfpListMapper
{
    /**
     * @return array{cfps: list<CfpItem>, meta: array{count: int}}
     */
    public function map(CfpList $list): array
    {
        $cfps = [];

        foreach ($list as $cfp) {
            $zone = $cfp->getTimezone();

            $cfps[] = [
                'name'           => $cfp->getName(),
                'uri'            => $cfp->getUri(),
                'dateCfpStart'   => $cfp->getDateCfpStart()
                    ->setTimezone($zone)->format('c'),
                'dateCfpEnd'     => $cfp->getDateCfpEnd()
                    ->setTimezone($zone)->format('c'),
                'location'       => $cfp->getLocation(),
                'latitude'       => $cfp->getLatitude(),
                'longitude'      => $cfp->getLongitude(),
                'description'    => $cfp->getDescription(),
                'dateEventStart' => $cfp->getDateEventStart()
                    ->setTimezone($zone)->format('c'),
                'dateEventEnd'   => $cfp->getDateEventEnd()
                    ->setTimezone($zone)->format('c'),
                'iconUri'        => $cfp->getIconUri(),
                'eventUri'       => $cfp->getEventUri(),
                'timezone'       => $zone->getName(),
                'tags'           => array_values(
                    array_unique($cfp->getTags())
                ),
                'sources'        => array_values(array_filter(
                    array_unique($cfp->getSource()),
                    static fn (string $source): bool => $source !== '',
                )),
                'lastChange'     => $cfp->getLastUpdated()->format('c'),
                '_rel'           => [
                    'cfp_uri' => 'v1/cfp/' . $cfp->getHash(),
                ],
            ];
        }

        return [
            'cfps' => $cfps,
            'meta' => [
                'count' => $list->count(),
            ],
        ];
    }
}
