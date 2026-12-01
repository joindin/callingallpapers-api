<?php
/**
 * Copyright (c) 2016-2016} Andreas Heigl<andreas@heigl.org>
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
 *
 * @author    Andreas Heigl<andreas@heigl.org>
 * @copyright 2016-2016 Andreas Heigl
 * @license   http://www.opensource.org/licenses/mit-license.php MIT-License
 * @version   0.0
 * @since     16.01.2016
 * @link      http://github.com/heiglandreas/callingallpapers
 */

declare(strict_types=1);

namespace Callingallpapers\Api\Renderer;

use Callingallpapers\Api\Entity\CfpList;
use DateTimeZone;
use Psr\Http\Message\ResponseInterface;
use Sabre\VObject\Component\VCalendar;

final class IcalendarRenderer implements RendererInterface
{
    public function render(
        ResponseInterface $response,
        CfpList $list,
        int $status = 200,
        string $template = 'cfp/list.twig'
    ): ResponseInterface {
        $icalendar = new VCalendar();

        foreach ($list as $cfp) {
            $zone = $cfp->getTimezone();
            $event = [
                'SUMMARY'     => $cfp->getName(),
                'DTSTART'     => $cfp->getDateCfpStart()->setTimezone($zone),
                'DTEND'       => $cfp->getDateCfpEnd()->setTimezone($zone),
                'URL'         => $cfp->getUri(),
                'DTSTAMP'     => $cfp->getLastUpdated()
                    ->setTimezone(new DateTimeZone('UTC')),
                'UID'         => 'v1/cfp/' . $cfp->getHash(),
                'DESCRIPTION' => $cfp->getDescription() ?? '',
                'LOCATION'    => $cfp->getLocation() ?? '',
            ];
            $latitude = $cfp->getLatitude();
            $longitude = $cfp->getLongitude();
            if ($latitude !== null && $longitude !== null) {
                $event['GEO'] = round($latitude, 6) . ';'
                    . round($longitude, 6);
            }

            $icalendar->add('VEVENT', $event);
        }

        $response->getBody()->write($icalendar->serialize());

        return $response
            ->withHeader('Content-Type', 'text/calendar')
            ->withStatus($status);
    }
}
