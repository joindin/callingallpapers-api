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
 * @since     01.03.2016
 * @link      http://github.com/heiglandreas/callingallpapers
 */

declare(strict_types=1);

namespace CallingallpapersTest\Api\Service;

use Callingallpapers\Api\Entity\Cfp;
use Callingallpapers\Api\Problem\EventUriUnreachable;
use Callingallpapers\Api\Problem\InvalidField;
use Callingallpapers\Api\Problem\MissingFields;
use Callingallpapers\Api\Service\CfpFactory;
use DateTimeImmutable;
use DateTimeZone;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CfpFactoryTest extends TestCase
{
    /**
     * @param list<Response|ConnectException> $responses
     */
    private static function client(array $responses): Client
    {
        return new Client([
            'handler' => HandlerStack::create(new MockHandler($responses)),
        ]);
    }

    #[Test]
    #[DataProvider('provideStrings')]
    public function settingNameStoresTheInputUnchanged(
        string $expected,
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setName($cfp, ['name' => $value]);

        self::assertSame($expected, $cfp->getName());
    }

    #[Test]
    public function settingNameFailsWithMissingArrayEntry(): void
    {
        $this->expectException(MissingFields::class);
        CfpFactory::setName(new Cfp(), []);
    }

    #[Test]
    #[DataProvider('provideStrings')]
    public function settingDescriptionStoresTheInputUnchanged(
        string $expected,
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setDescription($cfp, ['description' => $value]);

        self::assertSame($expected, $cfp->getDescription());
    }

    #[Test]
    public function settingDescriptionWorksWithMissingArrayEntry(): void
    {
        $cfp = new Cfp();
        CfpFactory::setDescription($cfp, []);

        self::assertNull($cfp->getDescription());
    }

    #[Test]
    #[DataProvider('provideStrings')]
    public function settingLocationStoresTheInputUnchanged(
        string $expected,
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setLocation($cfp, ['location' => $value]);

        self::assertSame($expected, $cfp->getLocation());
    }

    #[Test]
    public function settingLocationWorksWithMissingArrayEntry(): void
    {
        $cfp = new Cfp();
        CfpFactory::setLocation($cfp, []);

        self::assertNull($cfp->getLocation());
    }

    #[Test]
    public function settingTimezoneWorksWithCorrectString(): void
    {
        $cfp = new Cfp();
        CfpFactory::setTimezone($cfp, ['timezone' => 'Europe/Berlin']);

        self::assertEquals(
            new DateTimeZone('Europe/Berlin'),
            $cfp->getTimezone()
        );
    }

    #[Test]
    public function settingTimezoneWorksWithNestedArray(): void
    {
        $cfp = new Cfp();
        CfpFactory::setTimezone(
            $cfp,
            ['timezone' => ['timezone' => 'America/Toronto']]
        );

        self::assertSame('America/Toronto', $cfp->getTimezone()->getName());
    }

    #[Test]
    public function settingTimezoneFailsWithMissingArrayEntry(): void
    {
        $this->expectException(MissingFields::class);
        CfpFactory::setTimezone(new Cfp(), []);
    }

    #[Test]
    public function settingTimezoneFailsWithInvalidArrayEntry(): void
    {
        $this->expectException(InvalidField::class);
        CfpFactory::setTimezone(new Cfp(), ['timezone' => 'foo']);
    }

    #[Test]
    #[DataProvider('provideDateTime')]
    public function settingDateCfpStartWorksWithCorrectDateString(
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setDateCfpStart($cfp, ['dateCfpStart' => $value]);

        self::assertEquals(
            new DateTimeImmutable($value),
            $cfp->getDateCfpStart()
        );
    }

    #[Test]
    public function settingDateCfpStartWorksEvenWithMissingArrayEntry(): void
    {
        $cfp = new Cfp();
        CfpFactory::setDateCfpStart($cfp, []);

        self::assertEquals(
            new DateTimeImmutable('@0'),
            $cfp->getDateCfpStart()
        );
    }

    #[Test]
    public function settingAnInvalidDateFails(): void
    {
        $this->expectException(InvalidField::class);
        CfpFactory::setDateCfpStart(new Cfp(), ['dateCfpStart' => 'soon']);
    }

    #[Test]
    #[DataProvider('provideDateTime')]
    public function settingDateCfpEndWorksWithCorrectDateString(
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setDateCfpEnd($cfp, ['dateCfpEnd' => $value]);

        self::assertEquals(
            new DateTimeImmutable($value),
            $cfp->getDateCfpEnd()
        );
    }

    #[Test]
    public function settingDateCfpEndFailsWithMissingArrayEntry(): void
    {
        $this->expectException(MissingFields::class);
        CfpFactory::setDateCfpEnd(new Cfp(), []);
    }

    #[Test]
    #[DataProvider('provideDateTime')]
    public function settingDateEventStartWorksWithCorrectDateString(
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setDateEventStart($cfp, ['dateEventStart' => $value]);

        self::assertEquals(
            new DateTimeImmutable($value),
            $cfp->getDateEventStart()
        );
    }

    #[Test]
    public function settingDateEventStartWorksWithMissingArrayEntry(): void
    {
        $cfp = new Cfp();
        CfpFactory::setDateEventStart($cfp, []);

        self::assertEquals(
            new DateTimeImmutable('0000-00-00 00:00:00+00:00'),
            $cfp->getDateEventStart()
        );
    }

    #[Test]
    #[DataProvider('provideDateTime')]
    public function settingDateEventEndWorksWithCorrectDateString(
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setDateEventEnd($cfp, ['dateEventEnd' => $value]);

        self::assertEquals(
            new DateTimeImmutable($value),
            $cfp->getDateEventEnd()
        );
    }

    #[Test]
    public function settingDateEventEndWorksWithMissingArrayEntry(): void
    {
        $cfp = new Cfp();
        CfpFactory::setDateEventEnd($cfp, []);

        self::assertEquals(
            new DateTimeImmutable('0000-00-00 00:00:00+00:00'),
            $cfp->getDateEventEnd()
        );
    }

    #[Test]
    #[DataProvider('provideUri')]
    public function settingUriWorksWithCorrectString(
        string $expected,
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setUri($cfp, ['uri' => $value]);

        self::assertSame($expected, $cfp->getUri());
    }

    #[Test]
    public function settingUriFailsWithMissingArrayEntry(): void
    {
        $this->expectException(MissingFields::class);
        CfpFactory::setUri(new Cfp(), []);
    }

    #[Test]
    #[DataProvider('provideSanitizedUri')]
    public function settingEventUriStoresTheUriWithoutQuery(
        string $expected,
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setEventUri(
            $cfp,
            ['eventUri' => $value],
            self::client([new Response(200)])
        );

        self::assertSame($expected, $cfp->getEventUri());
    }

    #[Test]
    public function settingEventUriFollowsRedirects(): void
    {
        $cfp = new Cfp();
        CfpFactory::setEventUri(
            $cfp,
            ['eventUri' => 'http://wdv.de'],
            self::client([
                new Response(301, ['Location' => 'https://www.wdv.de']),
                new Response(200),
            ])
        );

        self::assertSame('https://www.wdv.de', $cfp->getEventUri());
    }

    #[Test]
    public function settingEventUriFailsWhenTheUriCannotBeReached(): void
    {
        $this->expectException(EventUriUnreachable::class);
        CfpFactory::setEventUri(
            new Cfp(),
            ['eventUri' => 'http://example.com'],
            self::client([new ConnectException(
                'offline',
                new Request('GET', 'http://example.com')
            )])
        );
    }

    #[Test]
    public function settingEventUriFailsWithMissingArrayEntry(): void
    {
        $this->expectException(MissingFields::class);
        CfpFactory::setEventUri(new Cfp(), [], self::client([]));
    }

    #[Test]
    public function settingIconUriWorksWithMissingArrayEntry(): void
    {
        $cfp = new Cfp();
        CfpFactory::setIconUri($cfp, []);

        self::assertNull($cfp->getIconUri());
    }

    #[Test]
    #[DataProvider('provideUri')]
    public function settingIconUriWorksWithCorrectString(
        string $expected,
        string $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setIconUri($cfp, ['iconUri' => $value]);

        self::assertSame($expected, $cfp->getIconUri());
    }

    /**
     * @param list<string> $expected
     * @param list<string> $value
     */
    #[Test]
    #[DataProvider('provideArray')]
    public function settingTagsStoresTheInputUnchanged(
        array $expected,
        array $value
    ): void {
        $cfp = new Cfp();
        CfpFactory::setTags($cfp, ['tags' => $value]);

        self::assertSame($expected, $cfp->getTags());
    }

    #[Test]
    public function settingTagsWorksWithMissingArrayEntry(): void
    {
        $cfp = new Cfp();
        CfpFactory::setTags($cfp, []);

        self::assertSame([], $cfp->getTags());
    }

    #[Test]
    public function settingSourceAddsTheSource(): void
    {
        $cfp = new Cfp();
        CfpFactory::setSource($cfp, ['source' => 'joind.in']);

        self::assertSame(['joind.in'], $cfp->getSource());
    }

    #[Test]
    public function settingGeolocationWithoutLatitudeDoesNothing(): void
    {
        $cfp = new Cfp();
        CfpFactory::setGeolocation($cfp, ['longitude' => '']);

        self::assertNull($cfp->getLongitude());
        self::assertNull($cfp->getLatitude());
    }

    #[Test]
    public function settingGeolocationWithoutLongitudeDoesNothing(): void
    {
        $cfp = new Cfp();
        CfpFactory::setGeolocation($cfp, ['latitude' => '']);

        self::assertNull($cfp->getLongitude());
        self::assertNull($cfp->getLatitude());
    }

    #[Test]
    #[DataProvider('provideFaultyGeolocations')]
    public function settingGeolocationFailsWithValuesOutOfRange(
        float $lat,
        float $lon
    ): void {
        $this->expectException(InvalidField::class);
        CfpFactory::setGeolocation(new Cfp(), [
            'latitude' => $lat,
            'longitude' => $lon,
        ]);
    }

    #[Test]
    #[DataProvider('provideGeolocations')]
    public function settingGeolocationWorksWithDifferentData(
        float $expectedLat,
        float $expectedLon,
        string $lat,
        string $lon
    ): void {
        $cfp = new Cfp();
        CfpFactory::setGeolocation($cfp, [
            'latitude' => $lat,
            'longitude' => $lon,
        ]);

        self::assertSame($expectedLon, $cfp->getLongitude());
        self::assertSame($expectedLat, $cfp->getLatitude());
    }

    #[Test]
    public function creatingACfpFailsWithMissingFields(): void
    {
        $this->expectException(MissingFields::class);
        $this->expectExceptionMessage(
            'The following fields are missing: "dateCfpEnd, uri, eventUri, '
            . 'timezone"'
        );
        new CfpFactory()->createCfp(['name' => 'x'], self::client([]));
    }

    #[Test]
    public function creatingACfpSetsAllFields(): void
    {
        $cfp = new CfpFactory()->createCfp([
            'name' => 'name',
            'dateCfpEnd' => '2026-02-01T12:00:00+01:00',
            'uri' => 'http://cfp.example.com',
            'eventUri' => 'http://example.com/',
            'timezone' => 'Europe/Berlin',
            'tags' => ['php'],
            'source' => 'joind.in',
            'latitude' => '50.1',
            'longitude' => '8.2',
        ], self::client([new Response(200)]));

        self::assertSame('name', $cfp->getName());
        self::assertSame('http://example.com', $cfp->getEventUri());
        self::assertSame('Europe/Berlin', $cfp->getTimezone()->getName());
        self::assertSame(['php'], $cfp->getTags());
        self::assertSame(['joind.in'], $cfp->getSource());
        self::assertSame(50.1, $cfp->getLatitude());
        self::assertSame(8.2, $cfp->getLongitude());
    }

    /**
     * @return list<array{string, string}>
     */
    public static function provideStrings(): array
    {
        return [
            ['foo', 'foo'],
            ['foo<script></script>', 'foo<script></script>'],
            ['It\'s "PHP"', 'It\'s "PHP"'],
        ];
    }

    /**
     * @return list<array{list<string>, list<string>}>
     */
    public static function provideArray(): array
    {
        return [
            [['foo', 'bar'], ['foo', 'bar']],
            [['foo<b>', 'bar'], ['foo<b>', 'bar']],
        ];
    }

    /**
     * @return list<array{string}>
     */
    public static function provideDateTime(): array
    {
        return [
            ['2016-12-13 12:23:34+02:00'],
        ];
    }

    /**
     * @return list<array{string, string}>
     */
    public static function provideUri(): array
    {
        return [
            ['http://example.com/', 'http://example.com/'],
            ['', 'grummel'],
        ];
    }

    /**
     * @return list<array{string, string}>
     */
    public static function provideSanitizedUri(): array
    {
        return [
            ['http://example.com', 'http://example.com'],
            ['http://example.com', 'http://example.com?test'],
            ['http://example.com', 'http://example.com/?test'],
        ];
    }

    /**
     * @return list<array{float, float, string, string}>
     */
    public static function provideGeolocations(): array
    {
        return [
            [1.0, 1.0, '1.0', '1.0'],
            [0.0, 10.0, 'foo', '1,0'],
        ];
    }

    /**
     * @return list<array{float, float}>
     */
    public static function provideFaultyGeolocations(): array
    {
        return [
            [90.01, 1.0],
            [-90.01, 0.0],
            [1.0, 180.01],
            [1.0, -180.01],
        ];
    }
}
