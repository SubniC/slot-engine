<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\Enums\TimeSlotIntersectionType;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TimeSlotTest extends TestCase
{
    /**
     * @return void
     *
     * @throws \Exception
     */
    public function testTimeSlotCreation()
    {
        // Test creating TimeSlot with duration specified in seconds
        $start1 = CarbonImmutable::parse('2023-07-03 10:00:00');
        $duration1 = random_int(1, 18000); // between 1 second and 5 hours
        $end1 = $start1->addSeconds($duration1);

        //Without pags or payload
        $window1 = new TimeSlot($start1, $duration1);
        $this->assertInstanceOf(TimeSlot::class, $window1);
        $this->assertEquals($start1, $window1->getStart());
        $this->assertEquals($end1, $window1->getEnd());
        $this->assertSame($duration1, $window1->getDuration());
        $this->assertEmpty($window1->getTags());
        $this->assertNull($window1->getPayload());

        // With Tags and payload
        $tags = ['tag1', 'tag2'];
        $payload = ['clave' => 'valor'];
        $window1 = new TimeSlot($start1, $duration1, $tags, $payload);
        $this->assertEquals($tags, $window1->getTags());
        $this->assertEquals($payload, $window1->getPayload());
    }

    /**
     * @return void
     *
     * @throws \Exception
     */
    public function testCopy()
    {
        $start = CarbonImmutable::parse('2023-07-03 10:00:00');
        $duration = random_int(1, 18000); // between 1 second and 5 hours
        $window = new TimeSlot($start, $duration);
        $copy = $window->copy();

        $this->assertNotSame($window, $copy);
        $this->assertNotSame($window->getStart(), $copy->getStart());
        $this->assertNotSame($window->getEnd(), $copy->getEnd());
        $this->assertEquals($window->getStart(), $copy->getStart());
        $this->assertEquals($window->getEnd(), $copy->getEnd());
        $this->assertEquals($window->getDuration(), $copy->getDuration());
        $this->assertEmpty($copy->getTags());
        $this->assertNull($copy->getPayload());

        // With Tags and payload
        $tags = ['tag1', 'tag2'];
        $payload = ['clave' => 'valor'];
        $window = new TimeSlot($start, $duration, $tags, $payload);
        $copy = $window->copy();
        $this->assertEquals($tags, $copy->getTags());
        $this->assertEquals($payload, $copy->getPayload());
    }

    /**
     * @return void
     *
     * @throws \Exception
     */
    public function testEquals()
    {
        $start = CarbonImmutable::parse('2023-07-03 10:00:00');
        $duration = random_int(1, 18000); // between 1 second and 5 hours
        $window1 = new TimeSlot($start, $duration);
        $window2 = new TimeSlot($start, $duration);
        $window3 = new TimeSlot($start->addSeconds(15), $duration);
        $tags = ['tag', 'tag2'];
        $window4 = new TimeSlot($start, $duration, $tags);

        $this->assertTrue($window1->equals($window2));
        $this->assertFalse($window1->equals($window3));
        //Is not equals, different tags
        $this->assertFalse($window1->equals($window4));
        //Is equal, same tags
        $this->assertTrue($window4->equals($window4));

    }

    /**
     * @return void
     */
    public function testCompareStart()
    {
        $start1 = CarbonImmutable::parse('2023-07-03 10:00:00');
        $start2 = CarbonImmutable::parse('2023-07-03 11:00:00');
        $duration = 3600; // 1 hour
        $window1 = new TimeSlot($start1, $duration);
        $window2 = new TimeSlot($start2, $duration);

        $this->assertLessThan(0, $window1->compareStart($window2));
        $this->assertGreaterThan(0, $window2->compareStart($window1));
        $this->assertSame(0, $window1->compareStart($window1));
    }

    /**
     * @return void
     */
    public function testCompareEnd()
    {
        $start = CarbonImmutable::parse('2023-07-03 10:00:00');
        $end1 = $start->addSeconds(3600); // 1 hour
        $end2 = $start->addSeconds(7200); // 2 hours
        $window1 = new TimeSlot($start, (int) abs($end1->diffInSeconds($start)));
        $window2 = new TimeSlot($start, (int) abs($end2->diffInSeconds($start)));

        $this->assertLessThan(0, $window1->compareEnd($window2));
        $this->assertGreaterThan(0, $window2->compareEnd($window1));
        $this->assertSame(0, $window1->compareEnd($window1));
    }

    /**
     * @return void
     */
    public function testCompareDuration()
    {
        $start = CarbonImmutable::parse('2023-07-03 10:00:00');
        $duration1 = 3600; // 1 hour
        $duration2 = 7200; // 2 hours
        $window1 = new TimeSlot($start, $duration1);
        $window2 = new TimeSlot($start, $duration2);

        $this->assertLessThan(0, $window1->compareDuration($window2));
        $this->assertGreaterThan(0, $window2->compareDuration($window1));
        $this->assertSame(0, $window1->compareDuration($window1));
    }

    /**
     * @return void
     *
     * @throws \Exception
     */
    public function testToJson()
    {
        $start = CarbonImmutable::parse('2023-07-03 10:00:00');
        $duration = random_int(1, 18000); // between 1 second and 5 hours
        $window = new TimeSlot($start, $duration);
        $expectedJson = json_encode([
            'id' => $window->getId(),
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $start->addSeconds($duration)->format('Y-m-d H:i:s'),
            'duration' => $duration,
        ]);

        $this->assertSame($expectedJson, json_encode($window));
    }

    /**
     * @return void
     */
    public function testZeroDurationValue()
    {
        $this->expectException(InvalidArgumentException::class);
        $start = CarbonImmutable::now();
        $duration = 0; // Zero duration is invalid a timewindow must have a duration of at least one second
        new TimeSlot($start, $duration);
    }

    /**
     * @return void
     */
    public function testNegativeDuration()
    {
        $this->expectException(InvalidArgumentException::class);
        $start = CarbonImmutable::now();
        $duration = -3600; // Negative duration
        new TimeSlot($start, $duration);
    }

    /**
     * @return void
     */
    public function testIntersects()
    {
        // Create TimeSlots
        $window1 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600); // 1 hour (ends at 11:00:00)
        $window2 = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:00:00'), 3600); // 1 hour (ends at 10:00:00)
        $window3 = new TimeSlot(CarbonImmutable::parse('2023-07-05 08:00:00'), 3600); // 1 hour (ends at 09:00:00)
        $window4 = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:00:00'), 3600); // 1 hour (ends at 12:00:00)
        $window5 = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:30:00'), 3600); // 1 hour (ends at 12:30:00)
        $window6 = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:30:00'), 3600); // 1 hour (ends at 10:30:00)
        $window7 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 1800); // 30 min (ends at 10:30:00)
        $window8 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:15:00'), 1800); // 30 min (ends at 10:45:00)
        $window9 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:30:00'), 1800); // 30 min (ends at 11:00:00)
        $window10 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:45:00'), 1800); // 30 min (ends at 11:15:00)
        $window11 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600); // 1 hour (ends at 11:00:00)

        // CASE 1 - Touching left, no intersection
        $this->assertFalse($window1->intersects($window2));
        $this->assertFalse($window2->intersects($window1));

        // CASE 2 - Almost touching left, no intersection
        $this->assertFalse($window1->intersects($window3));
        $this->assertFalse($window3->intersects($window1));

        // CASE 3 - Touching right, no intersection
        $this->assertFalse($window1->intersects($window4));
        $this->assertFalse($window4->intersects($window1));

        // CASE 4 - Almost touching right, no intersection
        $this->assertFalse($window1->intersects($window5));
        $this->assertFalse($window5->intersects($window1));

        // CASE 5 - $window6 is partially overlapping on the begging of $window1
        $this->assertTrue($window1->intersects($window6));
        $this->assertTrue($window6->intersects($window1));

        // CASE 6 - $window7 is fully overlapping on the beginning of $window1 (same start)
        $this->assertTrue($window1->intersects($window7));
        $this->assertTrue($window7->intersects($window1));

        // CASE 7 - $window8 is fully overlapping in the middle of $window1
        $this->assertTrue($window1->intersects($window8));
        $this->assertTrue($window8->intersects($window1));

        // CASE 8 - $window9 is fully overlapping in the end of $window1 (same end)
        $this->assertTrue($window1->intersects($window9));
        $this->assertTrue($window9->intersects($window1));

        // CASE 9 - $window10 is partially overlapping in the end of $window1
        $this->assertTrue($window1->intersects($window10));
        $this->assertTrue($window10->intersects($window1));

        // CASE 10 - $window11 has the same start and end than $window1
        $this->assertTrue($window1->intersects($window11));
        $this->assertTrue($window11->intersects($window1));

    }

    /**
     * @return void
     */
    public function testTouches()
    {
        // Create TimeSlots
        $window1_main = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600);
        $window2_touch = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:00:00'), 3600);
        $window3_touch = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:00:00'), 3600);
        $window4_no_touch = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:15:00'), 3600);
        $window5_contained = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:15:00'), 1800);
        $window6_intersects = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:45:00'), 1800);

        // CASE 1 - Window 1 touching window 2
        $this->assertTrue($window1_main->touches($window2_touch));
        $this->assertTrue($window2_touch->touches($window1_main));

        // CASE 2 - Window 3 touching window 3
        $this->assertTrue($window1_main->touches($window3_touch));
        $this->assertTrue($window3_touch->touches($window1_main));

        // CASE 3 - window1 is not touching window4
        $this->assertFalse($window1_main->touches($window4_no_touch));
        $this->assertFalse($window4_no_touch->touches($window1_main));

        // CASE 5 - never touching one with itself.
        $this->assertFalse($window1_main->touches($window1_main));
        $this->assertFalse($window2_touch->touches($window2_touch));

        // CASE 6 - intersect is not touch, if containing not touching
        $this->assertFalse($window1_main->touches($window5_contained));
        $this->assertFalse($window5_contained->touches($window1_main));

        // CASE 7 - intersect is not touch
        $this->assertFalse($window1_main->touches($window6_intersects));
        $this->assertFalse($window6_intersects->touches($window1_main));
    }

    /**
     * @return void
     */
    public function testIntersectsOrTouches()
    {
        // Create TimeSlots
        $commonWindow = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600); // 1 hour (ends at 11:00:00)
        $toucher = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:00:00'), 3600); // 1 hour (ends at 10:00:00)
        $intersector = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:15:00'), 1800); // 1 hour (ends at 09:00:00)
        $noTouchOrIntersects = new TimeSlot(CarbonImmutable::parse('2023-07-05 15:00:00'), 3600); // 1 hour (ends at 12:00:00)

        // CASE 1 - Touching left, no intersection
        $this->assertTrue($commonWindow->intersectsOrTouches($toucher));
        $this->assertTrue($toucher->intersectsOrTouches($commonWindow));

        // CASE 2 - Intersection
        $this->assertTrue($commonWindow->intersectsOrTouches($intersector));
        $this->assertTrue($intersector->intersectsOrTouches($commonWindow));

        // CASE 3 - far way, no intersection or touching
        $this->assertFalse($commonWindow->intersectsOrTouches($noTouchOrIntersects));
        $this->assertFalse($noTouchOrIntersects->intersectsOrTouches($commonWindow));
    }

    /**
     * @return void
     */
    public function testMergeIntersect()
    {
        // Arrange
        $start1 = CarbonImmutable::parse('2023-07-01 09:00:00');
        $duration1 = 3600; // 1 hour

        $start2 = CarbonImmutable::parse('2023-07-01 9:55:00');
        $duration2 = 1800; // 30 minutes

        $expectedStart = CarbonImmutable::parse('2023-07-01 09:00:00');
        $expectedEnd = CarbonImmutable::parse('2023-07-01 10:25:00');
        $expectedDuration = 5100; // 1 hour 2 minutes

        $window1 = new TimeSlot($start1, $duration1);
        $window2 = new TimeSlot($start2, $duration2);

        // Merge basico sin tags ni payload
        $mergedWindow = $window1->merge($window2);

        // Assert
        $this->assertInstanceOf(TimeSlot::class, $mergedWindow);
        $this->assertEquals($expectedStart, $mergedWindow->getStart());
        $this->assertEquals($expectedEnd, $mergedWindow->getEnd());
        $this->assertEquals($expectedDuration, $mergedWindow->getDuration());

        $window3 = new TimeSlot($start1, $duration1, ['tag1', 'tag2']);
        $window4 = new TimeSlot($start2, $duration2, ['tag3'], 'PAYLOAD2');

        // With tags and payload
        $mergedWindow2 = $window3->merge($window4);
        $this->assertEquals(['tag1', 'tag2', 'tag3'], $mergedWindow2->getTags());
        $this->assertNull($mergedWindow2->getPayload());

        // Reversed, with tags and payload
        $mergedWindow3 = $window4->merge($window3);
        $this->assertEquals(['tag3', 'tag1', 'tag2'], $mergedWindow3->getTags());
        $this->assertNull($mergedWindow3->getPayload());

        // Duplicated tags
        $window5 = new TimeSlot($start2, $duration2, ['tag3', 'tag2'], 'PAYLOAD2');
        $mergedWindow4 = $window3->merge($window5);
        $this->assertEquals(['tag1', 'tag2', 'tag3'], $mergedWindow4->getTags());
        $this->assertNull($mergedWindow4->getPayload());
    }

    /**
     * @return void
     */
    public function testMergeTouch()
    {
        // Arrange
        $start1 = CarbonImmutable::parse('2023-07-01 09:00:00');
        $duration1 = 3600; // 1 hour

        $start2 = CarbonImmutable::parse('2023-07-01 10:00:00');
        $duration2 = 3600; // 30 minutes

        $expectedStart = CarbonImmutable::parse('2023-07-01 09:00:00');
        $expectedEnd = CarbonImmutable::parse('2023-07-01 11:00:00');
        $expectedDuration = 7200;

        $window1 = new TimeSlot($start1, $duration1);
        $window2 = new TimeSlot($start2, $duration2);

        // Act
        $mergedWindow = $window1->merge($window2);

        // Assert
        $this->assertInstanceOf(TimeSlot::class, $mergedWindow);
        $this->assertEquals($expectedStart, $mergedWindow->getStart());
        $this->assertEquals($expectedEnd, $mergedWindow->getEnd());
        $this->assertEquals($expectedDuration, $mergedWindow->getDuration());
    }

    /**
     * @return void
     */
    public function testInvalidMerge()
    {
        // Arrange
        $start1 = CarbonImmutable::parse('2023-07-01 09:00:00');
        $duration1 = 3600; // 1 hour

        $start2 = CarbonImmutable::parse('2023-07-01 11:00:00');
        $duration2 = 1800; // 30 minutes

        $window1 = new TimeSlot($start1, $duration1);
        $window2 = new TimeSlot($start2, $duration2);

        // Act
        $mergedWindow = $window1->merge($window2);

        // Assert
        $this->assertFalse($mergedWindow);
    }

    /**
     * @return void
     */
    public function testContains()
    {
        // Create TimeSlots for testing
        $timeWindow1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 09:00:00'),
            3600
        );
        $timeWindow2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 9:30:00'),
            1800
        );
        $timeWindow3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 10:45:00'),
            1800
        );
        $timeWindow4 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 10:00:00'),
            7200
        );

        $timeWindow5 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 9:30:00'),
            1800
        );

        // Assertion: timeWindow1 does not contain timeWindow2
        $this->assertTrue($timeWindow1->contains($timeWindow2));
        $this->assertFalse($timeWindow2->contains($timeWindow1));

        // Assertion: timeWindow2 does not contain timeWindow3 and viceversa
        $this->assertFalse($timeWindow2->contains($timeWindow3));
        $this->assertFalse($timeWindow3->contains($timeWindow2));

        // Assertion: timeWindow4  does contain timeWindow3
        $this->assertTrue($timeWindow4->contains($timeWindow3));
        $this->assertFalse($timeWindow3->contains($timeWindow4));

        // Assertion: timeWindow2 and timeWindow5 contain each other (they are exactly equal)
        $this->assertTrue($timeWindow2->contains($timeWindow5));
        $this->assertTrue($timeWindow5->contains($timeWindow2));
    }

    /**
     * @return void
     */
    public function testGetIntersectDuration()
    {
        $start1 = CarbonImmutable::parse('2023-07-03 14:00:00');
        $duration1 = 3600;
        $timeSlot1 = new TimeSlot($start1, $duration1);

        $start2 = CarbonImmutable::parse('2023-07-03 14:30:00');
        $duration2 = 1800;
        $timeSlot2 = new TimeSlot($start2, $duration2);

        $overlapDuration = $timeSlot1->intersectDuration($timeSlot2);

        $this->assertEquals(1800, $overlapDuration);
    }

    /**
     * @return void
     */
    public function testGetDistanceToSlot()
    {
        $timeSlot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-03 14:00:00'),
            3600
        );

        $timeSlot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-03 15:30:00'),
            3600
        );

        $distance = $timeSlot1->distanceTo($timeSlot2);
        $this->assertEquals(1800, $distance);

        $distance = $timeSlot2->distanceTo($timeSlot1);
        $this->assertEquals(1800, $distance);

        $distance = $timeSlot1->distanceTo($timeSlot1);
        $this->assertEquals(0, $distance);
    }

    /**
     * @return void
     */
    public function testGetIntersectType()
    {
        // Create TimeSlots
        $window1 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600); // 1 hour (ends at 11:00:00)
        $window2 = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:00:00'), 3600); // 1 hour (ends at 10:00:00)
        $window3 = new TimeSlot(CarbonImmutable::parse('2023-07-05 08:00:00'), 3600); // 1 hour (ends at 09:00:00)
        $window4 = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:00:00'), 3600); // 1 hour (ends at 12:00:00)
        $window5 = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:30:00'), 3600); // 1 hour (ends at 12:30:00)
        $window6 = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:30:00'), 3600); // 1 hour (ends at 10:30:00)
        $window7 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 1800); // 30 min (ends at 10:30:00)
        $window8 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:15:00'), 1800); // 30 min (ends at 10:45:00)
        $window9 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:30:00'), 1800); // 30 min (ends at 11:00:00)
        $window10 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:45:00'), 1800); // 30 min (ends at 11:15:00)
        $window11 = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600); // 1 hour (ends at 11:00:00)

        // CASE 1 - Touching left, no intersection
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window1->intersectType($window2));
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window2->intersectType($window1));

        $this->assertEquals(TimeSlotIntersectionType::NONE, $window1->intersectType($window2));
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window2->intersectType($window1));

        // CASE 2 - Almost touching left, no intersection
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window1->intersectType($window3));
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window3->intersectType($window1));

        // CASE 3 - Touching right, no intersection
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window1->intersectType($window4));
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window4->intersectType($window1));

        // CASE 4 - Almost touching right, no intersection
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window1->intersectType($window5));
        $this->assertEquals(TimeSlotIntersectionType::NONE, $window5->intersectType($window1));

        // CASE 5 - $window6 is partially overlapping on the begging of $window1
        $this->assertEquals(TimeSlotIntersectionType::START, $window1->intersectType($window6));
        $this->assertEquals(TimeSlotIntersectionType::END, $window6->intersectType($window1));

        // CASE 6 - $window7 is fully overlapping on the beginning of $window1 (same start)
        $this->assertEquals(TimeSlotIntersectionType::CONTAINS, $window1->intersectType($window7));
        $this->assertEquals(TimeSlotIntersectionType::END, $window7->intersectType($window1));

        // CASE 7 - $window8 is fully overlapping in the middle of $window1
        $this->assertEquals(TimeSlotIntersectionType::CONTAINS, $window1->intersectType($window8));
        $this->assertEquals(TimeSlotIntersectionType::CONTAINED, $window8->intersectType($window1));

        // CASE 8 - $window9 is fully overlapping in the end of $window1 (same end)
        $this->assertEquals(TimeSlotIntersectionType::CONTAINS, $window1->intersectType($window9));
        $this->assertEquals(TimeSlotIntersectionType::START, $window9->intersectType($window1));

        // CASE 9 - $window10 is partially overlapping in the end of $window1
        $this->assertEquals(TimeSlotIntersectionType::END, $window1->intersectType($window10));
        $this->assertEquals(TimeSlotIntersectionType::START, $window10->intersectType($window1));

        // CASE 10 - $window11 has the same start and end than $window1
        $this->assertEquals(TimeSlotIntersectionType::FULL, $window1->intersectType($window11));
        $this->assertEquals(TimeSlotIntersectionType::FULL, $window11->intersectType($window1));
    }

    /**
     * @return void
     */
    public function testToString()
    {
        // Create a TimeSlot from 09:00:00 to 10:00:00
        $start = CarbonImmutable::parse('2023-07-01 09:00:00');
        $duration = 3600;
        $timeSlot = new TimeSlot($start, $duration);
        // Expected string representation: "from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds []"
        $expectedString = 'from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds payload: NO tags: []';
        // Assert that the string representation matches the expected value
        $this->assertEquals($expectedString, (string) $timeSlot);

        $timeSlot = new TimeSlot($start, $duration, ['tag1', 'tag2']);
        // Expected string representation: "from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds [tag1, tag2]"
        $expectedString = 'from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds payload: NO tags: [tag1, tag2]';
        // Assert that the string representation matches the expected value
        $this->assertEquals($expectedString, (string) $timeSlot);

        $timeSlot = new TimeSlot($start, $duration, ['tag1', 'tag2'], ['payload']);
        // Expected string representation: "from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds [tag1, tag2]"
        $expectedString = 'from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds payload: YES tags: [tag1, tag2]';
        // Assert that the string representation matches the expected value
        $this->assertEquals($expectedString, (string) $timeSlot);

        $timeSlot = new TimeSlot($start, $duration, [], ['payload']);
        // Expected string representation: "from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds [tag1, tag2]"
        $expectedString = 'from 2023-07-01 09:00:00 to 2023-07-01 10:00:00 for 3600 seconds payload: YES tags: []';
        // Assert that the string representation matches the expected value
        $this->assertEquals($expectedString, (string) $timeSlot);
    }

    /**
     * @return void
     */
    public function testResizeStart()
    {
        // Create an initial TimeSlot starting at 2023-07-05 10:00:00 with a duration of 3600 seconds (1 hour).
        $initialSlot = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600, ['resize_start'], 'PAYLOAD');

        // Resize the start to 2023-07-05 09:00:00.
        $newSlot = $initialSlot->resizeStart(CarbonImmutable::parse('2023-07-05 09:00:00'));

        // Verify the new TimeSlot has the expected start.
        $this->assertEquals('2023-07-05 09:00:00', $newSlot->getStart()->format('Y-m-d H:i:s'));
        // Verify the new TimeSlot has the expected end.
        $this->assertEquals('2023-07-05 11:00:00', $newSlot->getEnd()->format('Y-m-d H:i:s'));
        // Verify the duration has changed.
        $this->assertEquals(7200, $newSlot->getDuration());

        $this->assertEquals(['resize_start'], $newSlot->getTags());
        $this->assertEquals('PAYLOAD', $newSlot->getPayload());

        //-----------

        // Resize the start to 2023-07-05 10:30:00.
        $newSlot = $initialSlot->resizeStart(CarbonImmutable::parse('2023-07-05 10:30:00'));

        // Verify the new TimeSlot has the expected start.
        $this->assertEquals('2023-07-05 10:30:00', $newSlot->getStart()->format('Y-m-d H:i:s'));
        // Verify the new TimeSlot has the expected end.
        $this->assertEquals('2023-07-05 11:00:00', $newSlot->getEnd()->format('Y-m-d H:i:s'));

        // Verify the duration has changed.
        $this->assertEquals(1800, $newSlot->getDuration());

        //-----------

        $this->expectException(InvalidArgumentException::class);
        // Resize the start to 2023-07-05 11:30:00. (After the end)
        $initialSlot->resizeStart(CarbonImmutable::parse('2023-07-05 11:30:00'));

        $this->expectException(InvalidArgumentException::class);
        // Resize the start to 2023-07-05 11:00:00. (Exactly at the end)
        $initialSlot->resizeStart(CarbonImmutable::parse('2023-07-05 11:00:00'));
    }

    /**
     * @return void
     */
    public function testResizeEnd()
    {
        // Create an initial TimeSlot starting at 2023-07-05 10:00:00 with a duration of 3600 seconds (1 hour).
        $initialSlot = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600, ['resize_end'], 'PAYLOAD');

        // Resize the end to 2023-07-05 11:30:00.
        $newSlot = $initialSlot->resizeEnd(CarbonImmutable::parse('2023-07-05 11:30:00'));

        // Verify the new TimeSlot has the expected start.
        $this->assertEquals('2023-07-05 10:00:00', $newSlot->getStart()->format('Y-m-d H:i:s'));
        // Verify the new TimeSlot has the expected end.
        $this->assertEquals('2023-07-05 11:30:00', $newSlot->getEnd()->format('Y-m-d H:i:s'));
        // Verify the duration has changed.
        $this->assertEquals(5400, $newSlot->getDuration());

        $this->assertEquals(['resize_end'], $newSlot->getTags());
        $this->assertEquals('PAYLOAD', $newSlot->getPayload());

        //-----------

        // Resize the end to 2023-07-05 10:30:00.
        $newSlot = $initialSlot->resizeEnd(CarbonImmutable::parse('2023-07-05 10:30:00'));

        // Verify the new TimeSlot has the expected start.
        $this->assertEquals('2023-07-05 10:00:00', $newSlot->getStart()->format('Y-m-d H:i:s'));
        // Verify the new TimeSlot has the expected end.
        $this->assertEquals('2023-07-05 10:30:00', $newSlot->getEnd()->format('Y-m-d H:i:s'));
        // Verify the duration has changed.
        $this->assertEquals(1800, $newSlot->getDuration());

        //-----------

        $this->expectException(InvalidArgumentException::class);
        // Resize the end to a time before the start.
        $initialSlot->resizeEnd(CarbonImmutable::parse('2023-07-05 09:45:00'));

        $this->expectException(InvalidArgumentException::class);
        // Resize the end to exactly the start.
        $initialSlot->resizeEnd(CarbonImmutable::parse('2023-07-05 10:00:00'));
    }

    /**
     * @return void
     */
    public function testResize()
    {
        // Create an initial TimeSlot starting at 2023-07-05 10:00:00 with a duration of 3600 seconds (1 hour).
        $initialSlot = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600, ['resize'], 'PAYLOAD');

        // Resize the start to 2023-07-05 09:00:00 and the end to 2023-07-05 11:30:00.
        $newSlot = $initialSlot->resize(
            TimeSlot::make(
                CarbonImmutable::parse('2023-07-05 09:00:00'),
                9000,
            ),
        );

        $this->assertEquals(['resize'], $newSlot->getTags());
        $this->assertEquals('PAYLOAD', $newSlot->getPayload());

        // Verify the new TimeSlot has the expected start and end.
        $this->assertEquals('2023-07-05 09:00:00', $newSlot->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-05 11:30:00', $newSlot->getEnd()->format('Y-m-d H:i:s'));

        // Verify the duration has been updated correctly.
        $this->assertEquals(9000, $newSlot->getDuration());
    }

    /**
     * @return void
     */
    public function testFitInWindow()
    {
        // Create a time window.
        $window = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 7200); // 2 hours duration.

        // slot fully contained, equal to the window, the slot is inside the window
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 7200, ['fitIn'], 'PAYLOAD');
        $adjustedSlot = $slot->fitIn($window);
        $this->assertEquals($slot, $adjustedSlot);
        $this->assertEquals(['fitIn'], $slot->getTags());
        $this->assertEquals('PAYLOAD', $slot->getPayload());

        // slot fully contained, start matches, the slot is inside the window
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600);
        $adjustedSlot = $slot->fitIn($window);
        $this->assertEquals($slot, $adjustedSlot);

        // slot fully contained, in the middle, the slot is inside the window
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:30:00'), 3600);
        $adjustedSlot = $slot->fitIn($window);
        $this->assertEquals($slot, $adjustedSlot);

        // slot fully contained, end matches, the slot is inside the window
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:00:00'), 3600);
        $adjustedSlot = $slot->fitIn($window);
        $this->assertEquals($slot, $adjustedSlot);

        // slot must be trimmed at the front, the slot is inside the window
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:30:00'), 3600);
        $adjustedSlot = $slot->fitIn($window);
        $this->assertInstanceOf(TimeSlot::class, $adjustedSlot);
        $this->assertEquals('2023-07-05 10:00:00', $adjustedSlot->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-05 10:30:00', $adjustedSlot->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(1800, $adjustedSlot->getDuration());

        // slot must be trimmed at the back, the slot is inside the window
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:30:00'), 7200);
        $adjustedSlot = $slot->fitIn($window);
        $this->assertInstanceOf(TimeSlot::class, $adjustedSlot);
        $this->assertEquals('2023-07-05 10:30:00', $adjustedSlot->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-05 12:00:00', $adjustedSlot->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(5400, $adjustedSlot->getDuration());

        // slot is completely outside the window on the left
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 06:00:00'), 3600);
        $adjustedSlot = $slot->fitIn($window);
        $this->assertFalse($adjustedSlot);

        // slot is completely outside the window on the right
        $slot = new TimeSlot(CarbonImmutable::parse('2023-07-05 13:00:00'), 3600);
        $adjustedSlot = $slot->fitIn($window);
        $this->assertFalse($adjustedSlot);

    }

    /**
     * @return void
     */
    public function testCutWith()
    {
        // Create a TimeSlot starting at 2023-07-05 10:00:00 with a duration of 3600 seconds (1 hour).
        $slot_target = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600, ['cutWith'], 'PAYLOAD');

        // Case 1: $cutter cuts the start of $slot
        $cutter_start = new TimeSlot(CarbonImmutable::parse('2023-07-05 09:45:00'), 1800);
        $cutSlots = $slot_target->cutWith($cutter_start);
        $this->assertCount(1, $cutSlots);
        $this->assertInstanceOf(TimeSlot::class, $cutSlots[0]);
        $this->assertEquals('2023-07-05 10:15:00', $cutSlots[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-05 11:00:00', $cutSlots[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2700, $cutSlots[0]->getDuration());
        $this->assertEquals(['cutWith'], $cutSlots[0]->getTags());
        $this->assertEquals('PAYLOAD', $cutSlots[0]->getPayload());

        // Case 2: $cutter cuts the middle of $slot
        $cutter_middle = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:15:00'), 1800); // 30 minutes duration.

        $cutSlots = $slot_target->cutWith($cutter_middle);
        $this->assertCount(2, $cutSlots);
        $this->assertEquals('2023-07-05 10:00:00', $cutSlots[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-05 10:15:00', $cutSlots[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(900, $cutSlots[0]->getDuration()); // 15 minutes duration.
        $this->assertEquals(['cutWith'], $cutSlots[0]->getTags());
        $this->assertEquals('PAYLOAD', $cutSlots[0]->getPayload());
        $this->assertEquals('2023-07-05 10:45:00', $cutSlots[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-05 11:00:00', $cutSlots[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(900, $cutSlots[1]->getDuration()); // 15 minutes duration.
        $this->assertEquals(['cutWith'], $cutSlots[1]->getTags());
        $this->assertEquals('PAYLOAD', $cutSlots[1]->getPayload());

        // Case 2b: $cutter cuts the end of $slot
        $cutter_end = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:45:00'), 1800); // 30 minutes duration.
        $cutSlots = $slot_target->cutWith($cutter_end);
        $this->assertCount(1, $cutSlots);
        $this->assertEquals('2023-07-05 10:00:00', $cutSlots[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-05 10:45:00', $cutSlots[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2700, $cutSlots[0]->getDuration()); // 45 minutes duration.

        // Case 3: $cutter does not touch $slot
        $cutter_no_touch = new TimeSlot(CarbonImmutable::parse('2023-07-05 11:00:00'), 1800); // 30 minutes duration.
        $cutSlots = $slot_target->cutWith($cutter_no_touch);
        $this->assertFalse($cutSlots);

        // Case 4: $cutter is exactly equal to $slot
        $cutter_exact = new TimeSlot(CarbonImmutable::parse('2023-07-05 10:00:00'), 3600); // Same as $slot.
        $cutSlots = $slot_target->cutWith($cutter_exact);
        $this->assertCount(0, $cutSlots); // Should return an empty array.

    }

    public function testPayload(): void
    {
        // Test setting and getting payload
        $payload = ['key' => 'value'];
        $slot_target = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00:00'),
            3600,
            [],
            $payload
        );
        $this->assertSame($payload, $slot_target->getPayload());

        // Test null payload
        $slot_target = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00:00'),
            3600,
        );
        $this->assertNull($slot_target->getPayload());
    }

    public function testTags(): void
    {
        $tags = ['tag1', 'tag2'];
        $slot_target = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00:00'),
            3600,
            $tags,
        );

        // Test setting and getting tags
        $this->assertSame($tags, $slot_target->getTags());

        // Test empty tags
        $slot_target = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00:00'),
            3600,
            [],
        );
        $this->assertSame([], $slot_target->getTags());
    }
}
