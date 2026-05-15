<?php

declare(strict_types=1);

namespace SlotEngine\Tests\Unit\TimeRanges;

use Carbon\CarbonImmutable;
use SlotEngine\TimeRanges\TimeRanges;
use SlotEngine\TimeRanges\TimeRangesGenerator;
use PHPUnit\Framework\TestCase;

class TimeRangesFacadeTest extends TestCase
{
    public function testParseAcceptsSingleStringOrArray(): void
    {
        $svc = new TimeRanges();
        $anchor = CarbonImmutable::create(2026, 5, 18);

        $oneRule = $svc->parse('09:00:00...14:00:00', $anchor, $anchor);
        $manyRules = $svc->parse(['09:00:00...14:00:00'], $anchor, $anchor);

        $this->assertCount(1, $oneRule);
        $this->assertEquals($oneRule, $manyRules);
    }

    public function testParseEmptyReturnsEmpty(): void
    {
        $svc = new TimeRanges();
        $anchor = CarbonImmutable::create(2026, 5, 18);
        $this->assertSame([], $svc->parse(null, $anchor, $anchor));
        $this->assertSame([], $svc->parse([], $anchor, $anchor));
    }

    public function testGenerateFromPair(): void
    {
        $svc = new TimeRanges();
        $start = CarbonImmutable::create(2026, 5, 18, 9, 0, 0);
        $end = CarbonImmutable::create(2026, 5, 18, 14, 0, 0);

        $strings = $svc->generate([$start, $end], TimeRangesGenerator::MODE_TIME);

        $this->assertSame(['09:00:00...14:00:00'], $strings);
    }

    public function testGenerateFromArrayOfPairs(): void
    {
        $svc = new TimeRanges();
        $pairs = [
            [CarbonImmutable::create(2026, 5, 18, 9, 0, 0), CarbonImmutable::create(2026, 5, 18, 14, 0, 0)],
            [CarbonImmutable::create(2026, 5, 18, 16, 0, 0), CarbonImmutable::create(2026, 5, 18, 21, 0, 0)],
        ];

        $strings = $svc->generate($pairs, TimeRangesGenerator::MODE_TIME);
        $this->assertSame(['09:00:00...14:00:00', '16:00:00...21:00:00'], $strings);
    }

    public function testGenerateInvalidShapeReturnsEmpty(): void
    {
        $svc = new TimeRanges();
        $this->assertSame([], $svc->generate(null));
        $this->assertSame([], $svc->generate(['nonsense']));
    }
}
