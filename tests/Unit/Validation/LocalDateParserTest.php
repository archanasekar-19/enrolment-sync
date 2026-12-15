<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Validation;

use EnrolmentSync\Validation\InvalidDate;
use EnrolmentSync\Validation\LocalDateParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocalDateParserTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function validDates(): iterable
    {
        yield 'summer (NZDT, +13)' => ['2026-03-11T09:00:00', '2026-03-10T20:00:00+00:00'];
        yield 'winter (NZST, +12)' => ['2026-07-01T09:00:00', '2026-06-30T21:00:00+00:00'];
        yield 'space separator' => ['2026-03-11 09:00:00', '2026-03-10T20:00:00+00:00'];
        yield 'no seconds' => ['2026-03-11T09:00', '2026-03-10T20:00:00+00:00'];
        yield 'fractional seconds dropped' => ['2026-03-11T09:00:00.123', '2026-03-10T20:00:00+00:00'];
        yield 'surrounding whitespace' => [' 2026-03-11T09:00:00 ', '2026-03-10T20:00:00+00:00'];
        yield 'explicit Z is honoured' => ['2026-03-11T09:00:00Z', '2026-03-11T09:00:00+00:00'];
        yield 'explicit offset is honoured' => ['2026-03-11T09:00:00+05:30', '2026-03-11T03:30:00+00:00'];
        yield 'date only is midnight' => ['2026-03-11', '2026-03-10T11:00:00+00:00'];
    }

    #[DataProvider('validDates')]
    public function testConvertsLocalTimeToUtc(string $local, string $expectedUtc): void
    {
        self::assertSame($expectedUtc, (new LocalDateParser())->toUtc($local)->format('c'));
    }

    public function testDateOnlyCanMeanEndOfDay(): void
    {
        self::assertSame('2026-03-11T10:59:59+00:00', (new LocalDateParser())->toUtc('2026-03-11', true)->format('c'));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDates(): iterable
    {
        yield 'not ISO' => ['11/03/2026'];
        yield 'text' => ['next tuesday'];
        yield 'impossible day' => ['2026-02-30T09:00:00'];
        yield 'impossible hour' => ['2026-03-11T25:00:00'];
        yield 'empty' => [''];
    }

    #[DataProvider('invalidDates')]
    public function testRejects(string $value): void
    {
        $this->expectException(InvalidDate::class);

        (new LocalDateParser())->toUtc($value);
    }

        public function testTimeSkippedWhenClocksGoForwardIsRejected(): void
    {
        $this->expectException(InvalidDate::class);
        $this->expectExceptionMessage('does not exist in Pacific/Auckland');

        (new LocalDateParser())->toUtc('2026-09-27T02:30:00');
    }

    public function testRepeatedTimeWhenClocksGoBackUsesTheEarlierOccurrence(): void
    {
        self::assertSame('2026-04-04T13:30:00+00:00', (new LocalDateParser())->toUtc('2026-04-05T02:30:00')->format('c'));
    }
}