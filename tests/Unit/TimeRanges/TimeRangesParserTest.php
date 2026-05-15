<?php

declare(strict_types=1);

namespace SlotEngine\Tests\Unit\TimeRanges;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use SlotEngine\TimeRanges\TimeRangesParser;
use PHPUnit\Framework\TestCase;

class TimeRangesParserTest extends TestCase
{
    public function testDateRangeParsing(): void
    {
        $parser = new TimeRangesParser();
        $start = Carbon::createFromFormat('H:i:s', '12:00:00');
        $end = Carbon::createFromFormat('H:i:s', '21:45:00');

        $ranges = ['2021-01-16...2021-01-18', '2021-01-19...2021-01-20'];
        $result = $parser->parseRanges($ranges, $start, $end);

        $this->assertCount(2, $result);
        $this->assertEquals(
            CarbonImmutable::createFromFormat('Y-m-d', '2021-01-16')->startOfDay(),
            $result[0][0],
        );
        $this->assertEquals(
            CarbonImmutable::createFromFormat('Y-m-d', '2021-01-18')->endOfDay(),
            $result[0][1],
        );
    }

    public function testDateTimeRangeParsing(): void
    {
        $parser = new TimeRangesParser();
        $start = Carbon::createFromFormat('Y-m-d', '2021-01-16')->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', '2021-01-18')->endOfDay();

        $ranges = ['2021-01-16 10:00:00...2021-01-16 12:00:00'];
        $result = $parser->parseRanges($ranges, $start, $end);

        $this->assertCount(1, $result);
        $this->assertEquals(
            CarbonImmutable::createFromFormat('Y-m-d H:i:s', '2021-01-16 10:00:00'),
            $result[0][0],
        );
        $this->assertEquals(
            CarbonImmutable::createFromFormat('Y-m-d H:i:s', '2021-01-16 12:00:00'),
            $result[0][1],
        );
    }

    public function testTimeRangeExpandsAcrossWindowDays(): void
    {
        $parser = new TimeRangesParser();
        $start = Carbon::createFromFormat('Y-m-d', '2021-01-16')->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', '2021-01-18')->endOfDay();

        $ranges = ['10:00:00...12:00:00'];
        $result = $parser->parseRanges($ranges, $start, $end);

        // One pair per day in the inclusive window.
        $this->assertCount(3, $result);
        $this->assertEquals('2021-01-16 10:00:00', $result[0][0]->format('Y-m-d H:i:s'));
        $this->assertEquals('2021-01-17 10:00:00', $result[1][0]->format('Y-m-d H:i:s'));
        $this->assertEquals('2021-01-18 10:00:00', $result[2][0]->format('Y-m-d H:i:s'));
    }

    public function testSingleDateProduces24hPair(): void
    {
        $parser = new TimeRangesParser();
        $anchor = Carbon::createFromFormat('Y-m-d', '2021-01-16')->startOfDay();
        $result = $parser->parseRanges(['2021-01-16'], $anchor, $anchor);

        $this->assertCount(1, $result);
        $this->assertEquals('2021-01-16 00:00:00', $result[0][0]->format('Y-m-d H:i:s'));
        $this->assertEquals('2021-01-16 23:59:59', $result[0][1]->format('Y-m-d H:i:s'));
    }

    public function testUnknownRuleIsIgnored(): void
    {
        $parser = new TimeRangesParser();
        $anchor = Carbon::createFromFormat('Y-m-d', '2021-01-16');
        $result = $parser->parseRanges(['not-a-rule', '10:00:00...11:00:00'], $anchor, $anchor);
        $this->assertCount(1, $result);
    }

    public function testTimeRangeCrossingMidnightAddsADay(): void
    {
        $parser = new TimeRangesParser();
        $anchor = Carbon::createFromFormat('Y-m-d', '2021-01-16');
        $result = $parser->parseRanges(['23:00:00...01:00:00'], $anchor, $anchor);

        $this->assertCount(1, $result);
        $this->assertEquals('2021-01-16 23:00:00', $result[0][0]->format('Y-m-d H:i:s'));
        $this->assertEquals('2021-01-17 01:00:00', $result[0][1]->format('Y-m-d H:i:s'));
    }
}
