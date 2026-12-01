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
use Laminas\Feed\Writer\Feed;
use Psr\Http\Message\ResponseInterface;
use Throwable;

final class RssRenderer implements RendererInterface
{
    public function render(
        ResponseInterface $response,
        CfpList $list,
        int $status = 200,
        string $template = 'cfp/list.twig'
    ): ResponseInterface {
        $feed = new Feed();
        $feed->setTitle('Calling all Papers');
        $feed->setDescription('Calls for Papers that are currently open');
        $feed->setLink('https://callingallpapers.com');
        $feed->setFeedLink('https://api.callingallpapers.com/v1/cfp', 'rss');
        $feed->setFeedLink('https://api.callingallpapers.com/v1/cfp', 'atom');
        $feed->addAuthor([
            'name'  => 'Andreas Heigl',
            'email' => 'andreas@heigl.org',
            'uri'   => 'https://andreas.heigl.org',
        ]);
        $feed->setDateModified(time());

        foreach ($list as $cfp) {
            // Skip CfPs the feed writer rejects, e.g. without a valid URI.
            try {
                $entry = $feed->createEntry();
                $entry->setTitle($cfp->getName());
                $entry->setLink($cfp->getUri());
                $entry->setDateModified($cfp->getDateCfpEnd());
                $entry->setDateCreated($cfp->getDateCfpEnd());
                $entry->setDescription(sprintf(
                    'CfP for %3$s runs from %1$s to %2$s. '
                    . 'The event runs from %4$s to %5$s in %6$s',
                    $cfp->getDateCfpStart()->format('c'),
                    $cfp->getDateCfpEnd()->format('c'),
                    $cfp->getName(),
                    $cfp->getDateEventStart()->format('c'),
                    $cfp->getDateEventEnd()->format('c'),
                    $cfp->getLocation() ?? ''
                ));
                if ($cfp->getDescription() !== null) {
                    $entry->setContent($cfp->getDescription());
                }
                $entry->setId($cfp->getEventUri());

                $feed->addEntry($entry);
            } catch (Throwable) {
                continue;
            }
        }

        $response->getBody()->write($feed->export('rss'));

        return $response
            ->withHeader('Content-Type', 'application/rss+xml')
            ->withStatus($status);
    }
}
