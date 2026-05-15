<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\DurationParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use TypeError;

class DurationParserTest extends TestCase
{
    public function testParseDurationWithInteger(): void
    {
        $duration1 = 60;
        $result1 = DurationParser::parseDuration($duration1);
        $this->assertEquals($duration1, $result1);

        $duration2 = -60;
        $result2 = DurationParser::parseDuration($duration2);
        $this->assertEquals($duration2, $result2);
    }

    public function testParseDurationWithStringInSeconds(): void
    {
        $durationString = '60s';
        $result = DurationParser::parseDuration($durationString);
        $this->assertEquals(60, $result);

        $durationString = '-60s';
        $result = DurationParser::parseDuration($durationString);
        $this->assertEquals(-60, $result);
    }

    public function testParseDurationWithStringInMinutes(): void
    {
        $durationString = '5m';
        $result = DurationParser::parseDuration($durationString);
        $this->assertEquals(300, $result);

        $durationString = '-5m';
        $result = DurationParser::parseDuration($durationString);
        $this->assertEquals(-300, $result);
    }

    public function testParseDurationWithStringInHours(): void
    {
        $durationString = '2h';
        $result = DurationParser::parseDuration($durationString);
        $this->assertEquals(7200, $result);

        $durationString = '-2h';
        $result = DurationParser::parseDuration($durationString);
        $this->assertEquals(-7200, $result);
    }

    public function testParseDurationWithStringInvalidFormat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DurationParser::parseDuration('abc');
    }

    public function testParseDurationWithInvalidType(): void
    {
        $this->expectException(TypeError::class);
        DurationParser::parseDuration(null);
    }
}
