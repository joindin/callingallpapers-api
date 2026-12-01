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

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

class Cfp
{
    private string $uri = '';

    private string $name = '';

    private DateTimeImmutable $dateCfpStart;

    private DateTimeImmutable $dateCfpEnd;

    private ?string $location = null;

    private ?float $latitude = null;

    private ?float $longitude = null;

    private ?string $description = null;

    private DateTimeImmutable $dateEventStart;

    private DateTimeImmutable $dateEventEnd;

    private ?string $iconUri = null;

    private string $eventUri = '';

    private DateTimeZone $timezone;

    /** @var list<string> */
    private array $tags = [];

    private DateTimeImmutable $lastUpdate;

    /** @var list<string> */
    private array $source = [];

    public function __construct()
    {
        $this->dateCfpStart   = new DateTimeImmutable('@0');
        $this->dateCfpEnd     = new DateTimeImmutable();
        $this->dateEventStart = new DateTimeImmutable();
        $this->dateEventEnd   = new DateTimeImmutable();
        $this->lastUpdate     = new DateTimeImmutable();
        $this->timezone       = new DateTimeZone('UTC');
    }

    public function setUri(string $uri): void
    {
        $this->uri = $uri;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setDateCfpStart(DateTimeInterface $startDate): void
    {
        $this->dateCfpStart = DateTimeImmutable::createFromInterface(
            $startDate
        );
    }

    public function getDateCfpStart(): DateTimeImmutable
    {
        return $this->dateCfpStart;
    }

    public function setDateCfpEnd(DateTimeInterface $endDate): void
    {
        $this->dateCfpEnd = DateTimeImmutable::createFromInterface($endDate);
    }

    public function getDateCfpEnd(): DateTimeImmutable
    {
        return $this->dateCfpEnd;
    }

    public function getId(): string
    {
        return $this->getHash();
    }

    public function setLocation(?string $location): void
    {
        $this->location = $location;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLongitude(?float $longitude): void
    {
        $this->longitude = $longitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLatitude(?float $latitude): void
    {
        $this->latitude = $latitude;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDateEventStart(DateTimeInterface $startDate): void
    {
        $this->dateEventStart = DateTimeImmutable::createFromInterface(
            $startDate
        );
    }

    public function getDateEventStart(): DateTimeImmutable
    {
        return $this->dateEventStart;
    }

    public function setDateEventEnd(DateTimeInterface $endDate): void
    {
        $this->dateEventEnd = DateTimeImmutable::createFromInterface(
            $endDate
        );
    }

    public function getDateEventEnd(): DateTimeImmutable
    {
        return $this->dateEventEnd;
    }

    public function setIconUri(?string $iconUri): void
    {
        $this->iconUri = $iconUri;
    }

    public function getIconUri(): ?string
    {
        return $this->iconUri;
    }

    public function setEventUri(string $eventUri): void
    {
        $this->eventUri = rtrim($eventUri, '/');
    }

    public function getEventUri(): string
    {
        return $this->eventUri;
    }

    public function setTimezone(DateTimeZone|string $timezone): void
    {
        if (! $timezone instanceof DateTimeZone) {
            $timezone = new DateTimeZone($timezone);
        }

        $this->timezone = $timezone;
    }

    public function getTimezone(): DateTimeZone
    {
        return $this->timezone;
    }

    public function getHash(): string
    {
        return sha1($this->getEventUri());
    }

    /**
     * @param list<string> $tags
     */
    public function setTags(array $tags): void
    {
        $this->tags = $tags;
    }

    /**
     * @return list<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    public function getLastUpdated(): DateTimeImmutable
    {
        return $this->lastUpdate;
    }

    public function setLastUpdated(DateTimeInterface $date): void
    {
        $this->lastUpdate = DateTimeImmutable::createFromInterface($date);
    }

    /**
     * @param list<string> $source
     */
    public function setSource(array $source): void
    {
        $this->source = $source;
    }

    /**
     * @return list<string>
     */
    public function getSource(): array
    {
        return $this->source;
    }

    public function addSource(string $source): void
    {
        if (! in_array($source, $this->source, true)) {
            $this->source[] = $source;
        }
    }
}
