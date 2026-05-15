<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\Interfaces\ITimeWindow;
use SlotEngine\SlotBag;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use Exception;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SlotBagCommonTest extends TestCase
{
    public function testIsSlotAvailable()
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-10 00:00:00'),
            2592000 // 30 days in seconds
        ));

        // Slots already in the slotBag
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 08:00:00'),
            7200, // 2 hours in seconds
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 14:00:00'),
            7200,
        );

        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-25 09:00:00'),
            10800, // 3 hours in seconds
        );

        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);
        $slotBag->addOne($slot3);

        // Test slot that does not overlap with any existing slot
        $availableSlot = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 10:00:00'),
            7200,
        );
        $this->assertTrue($slotBag->isAvailable($availableSlot));

        // Test slot that overlaps with an existing slot
        $overlappingSlot = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 15:00:00'),
            7200,
        );
        $this->assertFalse($slotBag->isAvailable($overlappingSlot));
    }

    public function testIsSlotAvailableSameDay()
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 07:30:00'),
            3600 * 4
        ));

        // Slots already in the slotBag
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:00:00'),
            1800,
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 9:00:00'),
            3600,
        );

        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 10:15:00'),
            2700,
        );

        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);
        $slotBag->addOne($slot3);

        // Test slot that does not overlap with any existing slot (middle)
        $availableSlot = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:30:00'),
            1800,
        );
        $this->assertTrue($slotBag->isAvailable($availableSlot));

        // Test slot that does not overlap with any existing slot (beginning)
        $availableSlot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 07:30:00'),
            1800,
        );
        $this->assertTrue($slotBag->isAvailable($availableSlot2));

        // Test slot that does not overlap with any existing slot (end)
        $availableSlot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 11:00:00'),
            1800,
        );
        $this->assertTrue($slotBag->isAvailable($availableSlot3));

        // Test slot that overlaps in the beginning with an existing slot
        $overlappingSlot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 09:45:00'),
            1800,
        );
        $this->assertFalse($slotBag->isAvailable($overlappingSlot1));

        // Test slot that overlaps in the end with an existing slot
        $overlappingSlot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:35:00'),
            1800,
        );
        $this->assertFalse($slotBag->isAvailable($overlappingSlot2));

        // Test slot that overlaps in the middle with an existing slot
        $overlappingSlot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 9:30:00'),
            900,
        );
        $this->assertFalse($slotBag->isAvailable($overlappingSlot3));

        //        \SlotEngine\SlotPrinter::printGantt($slotBag->getSlots(), [$availableSlot,$availableSlot2,$availableSlot3,$overlappingSlot1,$overlappingSlot2,$overlappingSlot3], $slotBag->getWindow(), 15);

    }

    public function testIsSlotAvailableFailQuique()
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:00:00'),
            (int) abs(CarbonImmutable::parse('2023-07-03 20:00:00')
                ->diffInSeconds(CarbonImmutable::parse('2023-07-01 08:00:00')))
        ));

        // Slots already in the slotBag
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:00:00'),
            36000,
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-02 09:00:00'),
            12600,
        );
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-02 13:00:00'),
            3600,
        );
        $slot4 = new TimeSlot(
            CarbonImmutable::parse('2023-07-03 16:00:00'),
            3600,
        );

        // Test slot
        $testSlot = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 09:00:00'),
            3600,
        );

        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);
        $slotBag->addOne($slot3);
        $slotBag->addOne($slot4);

        $this->assertFalse($slotBag->isAvailable($testSlot));

    }

    public function testGetIntersectingSlot()
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-10 00:00:00'),
            86400
        ));

        // Creando 10 slots estratégicamente colocados
        $slots = [];
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 09:00:00'), 20 * 60); // 09:00 - 09:20
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 09:25:00'), 20 * 60); // 09:25 - 09:45
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 09:50:00'), 10 * 60); // 09:50 - 10:00
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 10:10:00'), 20 * 60); // 10:10 - 10:30
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 10:35:00'), 20 * 60); // 10:35 - 10:55
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 11:05:00'), 20 * 60); // 11:05 - 11:25
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 11:30:00'), 10 * 60); // 11:30 - 11:40
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 12:00:00'), 30 * 60); // 12:00 - 12:30
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 14:00:00'), 15 * 60); // 14:00 - 14:15
        $slots[] = new TimeSlot(CarbonImmutable::parse('2023-07-10 16:00:00'), 60 * 60); // 16:00 - 17:00

        $slotBag->addMany($slots);

        // CASO 1: checkSlot intersecta con el último slot.
        //    |-------|             checkSlot
        //              |----|      Slot[8]
        //                    |------------------| Slot[9]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 16:15:00'),
            30 * 60 // 16:15 - 16:45
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertEquals($slots[9], $interslot);

        // CASO 2: checkSlot intersecta solo con el primer slot.
        //       |---|            checkSlot
        //  |----------|         Slot[0]
        //              |---------| Slot[1]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 09:10:00'),
            5 * 60   // 09:10 - 09:15
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertEquals($slots[0], $interslot);

        // CASO 3: checkSlot intersecta con el primer y el segundo slot.
        //   |---------------|   checkSlot
        //  |----------|         Slot[0]
        //              |---------| Slot[1]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 09:10:00'),
            20 * 60   // 09:10 - 09:30
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertEquals($slots[0], $interslot);

        // CASO 4: checkSlot no intersecta con ningún slot pero está entre dos slots.
        //               |---|   checkSlot
        //  |----------|         Slot[0]
        //              |---------| Slot[1]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 09:45:05'),
            4 * 60    // 09:45:05 - 09:49:05
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertNull($interslot);

        // CASO 5: checkSlot es exactamente igual a slot2.
        //              |---------| checkSlot
        //  |----------|         Slot[0]
        //              |---------| Slot[1]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 09:25:00'),
            20 * 60   // 09:25 - 09:45
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertEquals($slots[1], $interslot);

        // CASO 6: checkSlot comienza exactamente donde termina slot1 y termina donde comienza slot2.
        //              |---|       checkSlot
        //  |----------|             Slot[1]
        //              |---------| Slot[2]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 09:45:00'),
            5 * 60  // 09:45 - 09:55
        );

        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertNull($interslot);

        // CASO 7: Todos los slots están después del checkSlot sin intersección.
        // |-------|                 checkSlot
        //           |----------|   Slot[1]
        //                       |---------| Slot[2]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 08:30:00'),
            30 * 60  // 08:30 - 09:00
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertNull($interslot);

        // CASO 8: checkSlot contiene a todos los slots dentro de él.
        // |-------------------------------|   checkSlot
        //  |----------|                      Slot[0]
        //              |---------|          Slot[1]
        //                         |-----|   Slot[2]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 08:45:00'),
            3 * 3600  // 08:45 - 11:45
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertEquals($slots[0], $interslot);

        // CASO 9: checkSlot intersecta con los primeros 3 slots.
        // |-------------------|           checkSlot
        //  |----------|                      Slot[0]
        //              |---------|          Slot[1]
        //                         |-----|   Slot[2]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 08:55:00'),
            2 * 3600 + 15 * 60  // 08:55 - 11:10
        );
        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertEquals($slots[0], $interslot);

        // CASO 10: checkSlot intersecta con el ultimo y penultimo slot.
        //                                       |-----| checkSlot
        //            |----------|                Slot[7]
        //                        |---------|    Slot[8]
        //                                   |-----|    Slot[9]
        $checkSlot = TimeSlot::make(
            CarbonImmutable::parse('2023-07-10 14:05:00'),
            3600 * 2  // 14:05 - 16:05
        );

        $interslot = $slotBag->getFirstIntersectingWith($checkSlot);
        $this->assertEquals($slots[8], $interslot);
    }

    public function testContainsSlot()
    {
        // Create a time window for the slotBag
        $window = new TimeSlot(
            CarbonImmutable::parse('2023-07-01'),
            86400
        );

        // Create some time slots
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 10:00:00'),
            4000
        );
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 11:00:00'),
            1800
        );
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 12:22:00'),
            1800
        );
        $slot4 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:02:00'),
            1800
        );
        $slot5 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 12:29:00'),
            3600
        );

        // Create the slotBag
        $slotBag = new SlotBag($window);

        // Add the slots to the slotBag
        $slotBag->addOne($slot1);
        $this->assertTrue($slotBag->contains($slot1));
        $this->assertFalse($slotBag->contains($slot2));
        $this->assertFalse($slotBag->contains($slot3));
        $this->assertFalse($slotBag->contains($slot4));
        $this->assertFalse($slotBag->contains($slot5));
        $this->assertEquals(1, $slotBag->count());

        $slotBag->addOne($slot2);
        $this->assertTrue($slotBag->contains($slot1));
        $this->assertTrue($slotBag->contains($slot2));
        $this->assertFalse($slotBag->contains($slot3));
        $this->assertFalse($slotBag->contains($slot4));
        $this->assertFalse($slotBag->contains($slot5));
        $this->assertEquals(2, $slotBag->count());

        $slotBag->addMany([$slot3, $slot4, $slot5]);
        $this->assertTrue($slotBag->contains($slot1));
        $this->assertTrue($slotBag->contains($slot2));
        $this->assertTrue($slotBag->contains($slot3));
        $this->assertTrue($slotBag->contains($slot4));
        $this->assertTrue($slotBag->contains($slot5));
        $this->assertEquals(5, $slotBag->count());

    }

    public function testHasSameSlotsWithSameSlots()
    {
        $window = new TimeSlot(CarbonImmutable::parse('2022-01-01 08:00:00'), 10800);
        $slot1 = new TimeSlot(CarbonImmutable::parse('2022-01-01 09:00:00'), 3600);
        $slot2 = new TimeSlot(CarbonImmutable::parse('2022-01-01 10:00:00'), 3600);

        $bag1 = new SlotBag($window);
        $bag1->addOne($slot1);
        $bag1->addOne($slot2);

        $bag2 = new SlotBag($window);
        $bag2->addOne($slot1);
        $bag2->addOne($slot2);

        $this->assertTrue($bag1->hasSameSlots($bag2));
    }

    public function testHasSameSlotsWithDifferentSlots()
    {
        $window = new TimeSlot(CarbonImmutable::parse('2022-01-01 08:00:00'), 10800);
        $slot1 = new TimeSlot(CarbonImmutable::parse('2022-01-01 09:00:00'), 3600);
        $slot2 = new TimeSlot(CarbonImmutable::parse('2022-01-01 10:00:00'), 3600);

        $bag1 = new SlotBag($window);
        $bag1->addOne($slot1);

        $bag2 = new SlotBag($window);
        $bag2->addOne($slot2);

        $this->assertFalse($bag1->hasSameSlots($bag2));
    }

    public function testEqualsWithSameSlotBag()
    {
        $window = new TimeSlot(CarbonImmutable::parse('2022-01-01 08:00:00'), 10800);
        $slot1 = new TimeSlot(CarbonImmutable::parse('2022-01-01 09:00:00'), 3600);
        $slot2 = new TimeSlot(CarbonImmutable::parse('2022-01-01 10:00:00'), 3600);

        $bag1 = new SlotBag($window);
        $bag1->addOne($slot1);
        $bag1->addOne($slot2);

        $bag2 = new SlotBag($window);
        $bag2->addOne($slot1);
        $bag2->addOne($slot2);

        $this->assertTrue($bag1->equals($bag2));
    }

    public function testEqualsWithDifferentWindows()
    {
        $window1 = new TimeSlot(CarbonImmutable::parse('2022-01-01 08:00:00'), 10800);
        $window2 = new TimeSlot(CarbonImmutable::parse('2022-01-01 08:00:05'), 10800);
        $slot1 = new TimeSlot(CarbonImmutable::parse('2022-01-01 09:00:00'), 3600);
        $slot2 = new TimeSlot(CarbonImmutable::parse('2022-01-01 10:00:00'), 3600);

        $bag1 = new SlotBag($window1);
        $bag1->addOne($slot1);
        $bag1->addOne($slot2);

        $bag2 = new SlotBag($window2);
        $bag2->addOne($slot1);
        $bag2->addOne($slot2);

        $this->assertFalse($bag1->equals($bag2));
    }

    public function testEqualsWithDifferentSlotBag()
    {
        $window1 = new TimeSlot(CarbonImmutable::parse('2022-01-01 08:00:00'), 10800);
        $slot1 = new TimeSlot(CarbonImmutable::parse('2022-01-01 09:00:00'), 3600);
        $slot2 = new TimeSlot(CarbonImmutable::parse('2022-01-01 10:00:00'), 3600);

        $bag1 = new SlotBag($window1);
        $bag1->addOne($slot1);
        $bag1->addOne($slot2);

        $window2 = new TimeSlot(CarbonImmutable::parse('2022-01-01 08:00:00'), 10800);
        $slot3 = new TimeSlot(CarbonImmutable::parse('2022-01-01 09:00:00'), 3600);
        $slot4 = new TimeSlot(CarbonImmutable::parse('2022-01-01 11:00:00'), 3600);

        $bag2 = new SlotBag($window2);
        $bag2->addOne($slot3);
        $bag2->addOne($slot4);

        $this->assertFalse($bag1->equals($bag2));
    }

    /**
     * @return void
     *
     * @throws Exception
     */
    /**
     * @return void
     *
     * @throws Exception
     */
    public function testSplit()
    {
        // Initialize a TimeSlot
        $duration = 250; // 300 seconds or 5 minutes
        $bagDuration = 400;
        $timeSlot = new TimeSlot(CarbonImmutable::parse('2023-07-01 08:00:00'), $duration);

        // Initialize an SlotBag
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:00:00'),
            $bagDuration
        ));

        // Add the slot to the slotBag
        $slotBag->addOne($timeSlot);

        // Split duration
        $splitDuration = 100;
        $expectedSlotBagCount = ceil($bagDuration / $splitDuration);
        $expectedSlotPartsCount = ceil($duration / $splitDuration);

        // Split the slotBag
        $splitSlotBags = $slotBag->split($splitDuration);

        // Check that the original slotBag is split correctly
        $this->assertCount($expectedSlotBagCount, $splitSlotBags); // We expect 3 slots

        // Check that each splitSlotBag has the expected duration
        foreach ($splitSlotBags as $i => $splitSlotBag) {
            $expectedDuration = $i < $expectedSlotPartsCount ? ($i == $expectedSlotPartsCount - 1) && ($duration % $splitDuration != 0) ? $duration % $splitDuration : $splitDuration : 0; // Last slotBag should be 50 seconds long, others are 100 seconds long
            $this->assertEquals($splitDuration, $splitSlotBag->getWindow()->getDuration());
            if ($expectedDuration > 0) {
                $this->assertEquals(1, $splitSlotBag->count());
                $this->assertEquals($expectedDuration, ($splitSlotBag->getSlots()[0])->getDuration());
            } else {
                $this->assertEquals(0, $splitSlotBag->count());
            }
        }
    }

    /**
     * @return void
     *
     * @throws Exception
     */
    /**
     * @return void
     *
     * @throws Exception
     */
    public function testSplitWithThreeTimeSlots()
    {
        // Initialize three TimeSlots
        $timeSlot1 = new TimeSlot(CarbonImmutable::parse('2023-07-01 00:00:00'), 600);
        $timeSlot2 = new TimeSlot(CarbonImmutable::parse('2023-07-01 00:10:00'), 600);
        $timeSlot3 = new TimeSlot(CarbonImmutable::parse('2023-07-01 00:20:00'), 600);

        // Initialize an SlotBag
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            1800
        ));

        $slotBag->addOne($timeSlot1);
        $slotBag->addOne($timeSlot2);
        $slotBag->addOne($timeSlot3);

        // Split duration
        $splitDuration = 900;  // 15 minutes

        // Split the slotBag
        $splitSlotBags = $slotBag->split($splitDuration);

        // Check that the original slotBag is split correctly
        $this->assertCount(2, $splitSlotBags);

        // First split bag should contain first slot and half of the second one
        $this->assertCount(2, $splitSlotBags[0]->getSlots());
        $this->assertEquals(600, $splitSlotBags[0]->getSlots()[0]->getDuration());
        $this->assertEquals(300, $splitSlotBags[0]->getSlots()[1]->getDuration());

        // Second split bag should contain half of the second slot and the third slot
        $this->assertCount(2, $splitSlotBags[1]->getSlots());
        $this->assertEquals(300, $splitSlotBags[1]->getSlots()[0]->getDuration());
        $this->assertEquals(600, $splitSlotBags[1]->getSlots()[1]->getDuration());
    }

    /**
     * @return void
     *
     * @throws Exception
     */
    /**
     * @return void
     *
     * @throws Exception
     */
    public function testSplitWithEmptyBag()
    {
        // Initialize an SlotBag with a total duration of 900 seconds (15 minutes)
        $timeSlot = new TimeSlot(CarbonImmutable::parse('2023-07-01 00:00:00'), 900);
        $slotBag = new SlotBag($timeSlot);

        // Split duration
        $splitDuration = 300;  // 5 minutes

        // Split the slotBag
        $splitSlotBags = $slotBag->split($splitDuration);

        // Check that the original slotBag is split correctly
        $this->assertCount(3, $splitSlotBags);

        // Each split bag should be empty
        foreach ($splitSlotBags as $splitSlotBag) {
            $this->assertCount(0, $splitSlotBag->getSlots());
        }
    }

    /**
     * @throws Exception
     */
    public function testSplitWithInvalidDuration(): void
    {
        // Intenta dividir con una duración inválida (mayor que la duración total del slot)
        // En este caso, esperamos que se lance una excepción

        $timeSlot = new TimeSlot(CarbonImmutable::parse('2023-07-01 00:00:00'), 900);
        $slotBag = new SlotBag($timeSlot);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Requested duration is greater than total duration');

        $slotBag->split(1800);
    }

    public function testToJson()
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2592000 // 30 days in seconds
        ));

        // Slots already in the slotBag
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 08:00:00'),
            7200, // 2 hours in seconds
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 14:00:00'),
            7200,
        );

        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);

        $expectedJson = json_encode([
            'id' => $slotBag->getId(),
            'window' => $slotBag->getWindow(),
            'slots' => $slotBag->getSlots(),
        ]);

        $this->assertSame($expectedJson, json_encode($slotBag));
    }

    public function testCalculateHash()
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2592000 // 30 days in seconds
        ));

        // Slots already in the slotBag
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 08:00:00'),
            7200, // 2 hours in seconds
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 14:00:00'),
            7200,
        );

        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);

        // Expected hash value
        $expectedHash = hash('sha256', $slotBag->getWindow()->getHash().$slot1->getHash().$slot2->getHash());

        // Calculate the hash using the calculateHash method
        $actualHash = $slotBag->calculateHash();

        // Assert that the calculated hash matches the expected value
        $this->assertEquals($expectedHash, $actualHash);
    }

    public function testArrayAccessGet(): void
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2592000 // 30 days in seconds
        ));

        // Slots already in the slotBag
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 08:00:00'),
            7200, // 2 hours in seconds
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 14:00:00'),
            7200,
        );

        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);

        // Comprueba que el primer elemento se puede obtener con el índice 0.
        $this->assertTrue($slot2->equals($slotBag[0]));
        $this->assertTrue($slot1->equals($slotBag[1]));
    }

    public function testArrayAccessExists(): void
    {
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2592000 // 30 days in seconds
        ));

        $this->assertFalse(isset($slotBag[0]));

        // Slots already in the slotBag
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 08:00:00'),
            7200, // 2 hours in seconds
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 14:00:00'),
            7200,
        );

        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);

        $this->assertTrue(isset($slotBag[0]));
        $this->assertTrue(isset($slotBag[1]));
    }

    public function testArrayAccessSet(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid action, to add a slot to the bag use the addSlot() method.');

        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2592000 // 30 days in seconds
        ));

        $slotBag[0] = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 14:00:00'),
            7200,
        );
    }

    public function testArrayAccessUnset(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid action, to remove a slot from the bag use the removeSlot() method.');

        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2592000 // 30 days in seconds
        ));

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 14:00:00'),
            7200,
        );

        $slotBag->addOne($slot1);

        $this->assertTrue(isset($slotBag[0]));
        unset($slotBag[0]);
    }

    public function testIterateBag(): void
    {
        $slots = [
            new TimeSlot(
                CarbonImmutable::parse('2023-07-10 14:00:00'),
                7200,
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-15 08:00:00'),
                7200, // 2 hours in seconds
            ),
        ];

        $slotBag = SlotBag::fromSlotList($slots);

        foreach ($slotBag as $index => $slot) {
            $this->assertInstanceOf(ITimeWindow::class, $slot);
            $this->assertTrue($slot->equals($slots[$index]));
        }
    }

    public function testGetWindowTotalDuration(): void
    {
        $windowDurationSeconds = 15000;
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-10 00:00:00'),
            $windowDurationSeconds
        ));

        $this->assertEquals($windowDurationSeconds, $slotBag->getWindowTotalDuration());
    }

    public function testGetAssignedTime(): void
    {
        $windowDurationSeconds = 15000;
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-10 08:00:00'),
            $windowDurationSeconds
        ));

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 08:00:00'),
            7200, // 2 hours in seconds
        );
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 10:05:00'),
            7200,
        );

        //Fuera de la ventana!
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 07:00:00'),
            3600,
        );

        $slotBag->addOne($slot1);
        $this->assertEquals(7200, $slotBag->getAssignedTime());

        $slotBag->addOne($slot2);
        $this->assertEquals(14400, $slotBag->getAssignedTime());

        $slotBag->addOne($slot3);
        $this->assertEquals(14400, $slotBag->getAssignedTime());

        $slotBag->removeOne($slot2);
        $this->assertEquals(7200, $slotBag->getAssignedTime());

        $cutter = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 9:30:00'),
            3600,
        );
        $slotBag->addOne($slot2);
        $slotBag->cut($cutter);
        $this->assertEquals(11100, $slotBag->getAssignedTime());
    }

    public function testGetUsagePercent(): void
    {
        $windowDurationSeconds = 15000;
        $slotBag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-10 08:00:00'),
            $windowDurationSeconds
        ));

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 08:00:00'),
            7200, // 2 hours in seconds
        );
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-10 10:05:00'),
            1789,
        );

        //Fuera de la ventana!
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-15 07:00:00'),
            3600,
        );

        $slotBag->addOne($slot1);
        $this->assertEquals(48, $slotBag->getUsagePercent());

        $slotBag->addOne($slot2);
        $this->assertEquals(60, $slotBag->getUsagePercent());

        $slotBag->addOne($slot3);
        $this->assertEquals(60, $slotBag->getUsagePercent());
    }

    public function testCutFullSlots()
    {
        // Create a time window for the calendar
        $window = new TimeSlot(
            CarbonImmutable::parse('2023-07-01'),
            86400
        );

        // Create some time slots

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:00:00'),
            1800
        );
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 08:00:00'),
            1800
        );
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 10:00:00'),
            4000
        );
        $slot4 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 11:00:00'),
            1800
        );
        $slot5 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 12:00:00'),
            1800
        );

        // Create the calendar
        $slotBag = new SlotBag($window);

        // Add the slots to the calendar
        $result = $slotBag->addOne($slot5);
        $this->assertTrue($result);
        $result = $slotBag->addOne($slot4);
        $this->assertTrue($result);
        $result = $slotBag->addOne($slot3);
        $this->assertTrue($result);
        $result = $slotBag->addOne($slot2);
        $this->assertTrue($result);
        $result = $slotBag->addOne($slot1);
        $this->assertTrue($result);

        //Assert the state of the SlotBag
        $this->assertEquals(5, $slotBag->count());
        $this->assertTrue($slotBag->contains($slot3));
        $this->assertTrue($slotBag->contains($slot4));
        $this->assertTrue($slotBag->contains($slot1));
        $this->assertTrue($slotBag->contains($slot2));
        $this->assertTrue($slotBag->contains($slot5));

        // Remove a slot that exists
        $this->assertTrue($slotBag->cut($slot4));

        // Assert that the removed slot is no longer in the calendar
        $this->assertFalse($slotBag->contains($slot4));

        // Remove a slot that does not exist
        $nonexistentSlot = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 13:00:00'),
            1800
        );
        // The result will be true, no slot in the window of $nonexistentSlot,
        // so the time is empty on the bag
        $result = $slotBag->cut($nonexistentSlot);
        $this->assertFalse($result);

        // Assert that the remaining slots still exist in the calendar
        $this->assertEquals(4, $slotBag->count());
        $this->assertTrue($slotBag->contains($slot1));
        $this->assertTrue($slotBag->contains($slot2));
        $this->assertTrue($slotBag->contains($slot3));
        $this->assertTrue($slotBag->contains($slot5));
    }

    public function testCutOverlappingSlot()
    {
        // Create a time window for the calendar
        $window = new TimeSlot(
            CarbonImmutable::parse('2023-07-01'),
            86400
        );

        // Create some timeslots; when merged it will be a solid slot from 6AM to 8AM
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:00:00'),
            3600
        );
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 07:00:00'),
            3600
        );

        // This slot represents a window that must be cleared from the bag
        $slot3_to_remove = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:30:00'),
            1800
        );

        // Create the slot bag
        $slotBag = new SlotBag($window);

        // Add slots 1 and 2 to the bag
        $result = $slotBag->addOne($slot1);
        $this->assertTrue($result);

        $result = $slotBag->addOne($slot2);
        $this->assertTrue($result);

        //        (new SlotTools())->printAppointmentList($slotBag);
        //        dd();

        $this->assertEquals('2023-07-01 06:00:00', $slotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:00:00', $slotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:00:00', $slotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $slotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $slotBag->count());

        //Remove the slot between 6:30 and 7am
        $result = $slotBag->cut($slot3_to_remove);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $slotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:30:00', $slotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:00:00', $slotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $slotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $slotBag->count());

        // Create a new timeslot to remove, this time the slot "cuts"
        // the end of the first slot in the bag and the begging of the
        // second slot in the bag.
        $slot4_to_remove = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:05:00'),
            3600
        );

        $result = $slotBag->cut($slot4_to_remove);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $slotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:05:00', $slotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:05:00', $slotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $slotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $slotBag->count());

        //Este se queda en medio de los dos que ya teniamos de antes
        $slot5 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:30:00'),
            1800
        );

        $result = $slotBag->addOne($slot5);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $slotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:05:00', $slotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:30:00', $slotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:00:00', $slotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:05:00', $slotBag[2]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $slotBag[2]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(3, $slotBag->count());

        // Este va a recortar el final del primero, se va a comer el segundo entero y le va a cortar el principio al tercero
        $slot6_to_remove = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:03:00'),
            3600 + 60 * 4
        );

        $result = $slotBag->cut($slot6_to_remove);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $slotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:03:00', $slotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:07:00', $slotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $slotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $slotBag->count());
    }
}
