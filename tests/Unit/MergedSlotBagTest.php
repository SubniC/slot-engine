<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\MergedSlotBag;
use SlotEngine\SlotBag;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class MergedSlotBagTest extends TestCase
{
    /**
     * @return void
     */
    public function testAddSlot()
    {
        $mergedSlotBag = new MergedSlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2678399
        ));

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00:00'),
            3600 // 1 hour
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-07 14:00:00'),
            5400 // 1 hour 30 minutes
        );

        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-07 15:00:00'),
            3600 // 1 hour
        );

        $mergedSlotBag->addOne($slot2);
        $this->assertEquals(1, $mergedSlotBag->count());
        $this->assertTrue($mergedSlotBag->contains($slot2));

        $mergedSlotBag->addOne($slot1);
        $this->assertEquals(2, $mergedSlotBag->count());
        $this->assertTrue($mergedSlotBag->contains($slot2));
        $this->assertTrue($mergedSlotBag->contains($slot1));

        $mergedSlotBag->addOne($slot3);
        $this->assertEquals(2, $mergedSlotBag->count());
        $this->assertFalse($mergedSlotBag->contains($slot2));
        $this->assertFalse($mergedSlotBag->contains($slot3));
        $this->assertTrue($mergedSlotBag->contains($slot1));
        $this->assertTrue($mergedSlotBag->contains($slot2->merge($slot3)));
    }

    /**
     * @return void
     */
    public function testAddSlots()
    {
        $mergedSlotBag = new MergedSlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2678399
        ));

        $slots = [
            new TimeSlot(
                CarbonImmutable::parse('2023-07-05 10:00:00'),
                3600 // 1 hour
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-10 09:00:00'),
                3600 // 30 minutes
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-10 09:30:00'),
                6400 // 1 hour
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-05 10:15:00'),
                3600 // 1 hour
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-30 13:00:00'),
                7200 // 2 hours
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-30 17:00:00'),
                7200 // 2 hours
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-15 10:00:00'),
                5400 // 1 hour 30 minutes
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-15 11:15:00'),
                5400 // 1 hour 30 minutes
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-20 12:00:00'),
                7200 // 2 hours
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-20 13:00:00'),
                7200 // 2 hours
            ),
        ];

        // Adding 8 overlapping slots
        $mergedSlotBag->addMany($slots);
        $this->assertEquals(6, $mergedSlotBag->count());
    }

    /**
     * @return void
     */
    public function testAddSlotEvenPartially()
    {
        //Create the bag for all the tests.
        $mergedSlotBag = new MergedSlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 10:00:00'),
            3600 * 2
        ));

        // Bigger than the bag for both sides
        $slot0 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 09:00:00'),
            3600 * 4
        );

        // Test if we can add a container slot to the bag, the window is contained in the slot
        // so the slot must be trimmer in both sides to fit and will have all the window duration.
        $result = $mergedSlotBag->addOneEvenPartially($slot0);
        $this->assertTrue($result);
        $this->assertEquals(1, $mergedSlotBag->count());
        $this->assertEquals($mergedSlotBag->getWindow()->getStart(), $mergedSlotBag[0]->getStart());
        $this->assertEquals($mergedSlotBag->getWindow()->getEnd(), $mergedSlotBag[0]->getEnd());
        //Clean for the rest of the tests.
        $result = $mergedSlotBag->removeOne($mergedSlotBag[0]);
        $this->assertTrue($result);
        $this->assertEquals(0, $mergedSlotBag->count());

        // This slot starts 30minutes before than the bag window, the start mus be trimmed to window->start()
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 9:30:00'),
            3600 // 1 hour
        );
        $result = $mergedSlotBag->addOneEvenPartially($slot1);
        $this->assertTrue($result);
        $this->assertEquals(1, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));

        // This slot ends 30minutes after the bag window, the slot->end must be trimmed to window->end()
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 11:30:00'),
            5400 // 1 hour 30 minutes
        );
        $result = $mergedSlotBag->addOneEvenPartially($slot2);
        $this->assertTrue($result);
        $this->assertEquals(2, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 11:30:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 12:00:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));

        // This slot is contained on the window and fit in the bag, so it must be added as is.
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 10:30:00'),
            3600 // 1 hour
        );

        //        dump((string)$slot3);
        //        SlotEngine::printAppointmentList($mergedSlotBag);
        $result = $mergedSlotBag->addOneEvenPartially($slot3);
        //        SlotEngine::printAppointmentList($mergedSlotBag);

        //        dd($result, $mergedSlotBag[0]->touches($mergedSlotBag[1]), $mergedSlotBag[0]->intersects($mergedSlotBag[1]));
        //        dd($mergedSlotBag, $result);
        $this->assertTrue($result);
        $this->assertEquals(1, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 12:00:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));

        // This slot is fully out of the bag time window, so it must be rejected
        $slot4 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:00:00'),
            3600 // 1 hour
        );

        $result = $mergedSlotBag->addOneEvenPartially($slot4);
        $this->assertFalse($result);
        $this->assertEquals(1, $mergedSlotBag->count());
    }

    /**
     * @return void
     */
    public function testAddSlotsEvenPartially()
    {
        $mergedSlotBag = new MergedSlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-02 00:00:00'),
            2678399
        ));

        $result = $mergedSlotBag->addManyEvenPartially([]);
        $this->assertFalse($result);

        // Add many relevant slots
        $slots = [
            new TimeSlot(
                CarbonImmutable::parse('2023-07-01 23:30:00'), //Este se sale de la ventana
                3600 // 1 hour
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-10 09:00:00'),
                3600 // 30 minutes
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-10 09:30:00'),
                6400 // 1 hour
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-05 10:15:00'),
                3600 // 1 hour
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-30 13:00:00'),
                7200 // 2 hours
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-30 17:00:00'),
                7200 // 2 hours
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-15 10:00:00'),
                5400 // 1 hour 30 minutes
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-15 11:15:00'),
                5400 // 1 hour 30 minutes
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-20 12:00:00'),
                7200 // 2 hours
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-08-01 22:30:00'), //Este se sale de la ventana
                7200 // 2 hours
            ),
        ];
        // Adding 8 overlapping slots
        $result = $mergedSlotBag->addManyEvenPartially($slots);

        $this->assertTrue($result);
        $this->assertEquals(8, $mergedSlotBag->count());
    }

    /**
     * @return void
     */
    public function testAddRepeatedSlot()
    {
        $slotbag = new MergedSlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2678399
        ));

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00:00'),
            3600 // 1 hour
        );

        // Adding the first slot should succeed
        $result = $slotbag->addOne($slot1);
        $this->assertTrue($result);
        $this->assertEquals(1, $slotbag->count());
        $this->assertEquals($slot1->getDuration(), $slotbag->getAssignedTime());

        // Re-adding the same slot should return false but nothing happened
        $result = $slotbag->addOne($slot1);
        $this->assertFalse($result);
        $this->assertEquals(1, $slotbag->count());
        $this->assertEquals($slot1->getDuration(), $slotbag->getAssignedTime());

    }

    /**
     * @return void
     */
    public function testAddSlotOutOfTheWindow()
    {
        $slotbag = new MergedSlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2678399
        ));

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2025-09-05 10:00:00'),
            3600 // 1 hour
        );

        // Adding the first slot should succeed
        $result = $slotbag->addOne($slot1);
        $this->assertFalse($result);
        $this->assertEquals(0, $slotbag->count());
    }

    /**
     * @return void
     */
    public function testSlotOrderWithoutMerge()
    {
        $mergedSlotBag = new MergedSlotBag(new TimeSlot(CarbonImmutable::parse('2023-07-04'), 259200));

        // Crear los slots desordenados
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00'),
            3600
        );
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 09:00'),
            1800
        );
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 11:30'),
            1800
        );
        $slot4 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 14:00'),
            7200
        );
        $slot5 = new TimeSlot(
            CarbonImmutable::parse('2023-07-06 08:00'),
            5400
        );

        // Añadir los slots al calendario
        $mergedSlotBag->addOne($slot5);
        $mergedSlotBag->addOne($slot1);
        $mergedSlotBag->addOne($slot4);
        $mergedSlotBag->addOne($slot2);
        $mergedSlotBag->addOne($slot3);

        // Obtener los slots ordenados del calendario
        $slots = $mergedSlotBag->getSlots();
        // Verificar que los slots están ordenados correctamente
        $expectedSlots = [$slot2, $slot1, $slot3, $slot4, $slot5];
        $this->assertEquals($expectedSlots, $slots);
    }

    /**
     * @return void
     */
    public function testSlotOrderWithMerge()
    {
        $mergedSlotBag = new MergedSlotBag(new TimeSlot(CarbonImmutable::parse('2023-07-04'), 259200));

        // Crear los slots desordenados
        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 09:00'),
            1800
        );
        $slot3 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00'),
            3600
        );
        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:30'),
            1800
        );
        $slot4 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 14:00'),
            7200
        );
        $slot5 = new TimeSlot(
            CarbonImmutable::parse('2023-07-06 08:00'),
            5400
        );

        // Añadir los slots al calendario
        $mergedSlotBag->addOne($slot5);
        $mergedSlotBag->addOne($slot1);
        $mergedSlotBag->addOne($slot4);
        $mergedSlotBag->addOne($slot2);
        $mergedSlotBag->addOne($slot3);

        // Instantiate a SlotBag instead a MergedSlotBag to avoid merging, we are giving
        // the slotbag the correct slots to compare with the merged version, this must be this way.
        $expectedSlotBag = SlotBag::fromSlotList([$slot2, $slot1->merge($slot3), $slot4, $slot5]);
        $this->assertTrue($mergedSlotBag->hasSameSlots($expectedSlotBag));
    }

    /**
     * @return void
     */
    public function testRemoveSlot()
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
        $mergedSlotBag = new MergedSlotBag($window);

        // Add the slots to the calendar
        $result = $mergedSlotBag->addOne($slot5);
        $this->assertTrue($result);
        $result = $mergedSlotBag->addOne($slot4);
        $this->assertTrue($result);
        $result = $mergedSlotBag->addOne($slot3);
        $this->assertTrue($result);
        $result = $mergedSlotBag->addOne($slot2);
        $this->assertTrue($result);
        $result = $mergedSlotBag->addOne($slot1);
        $this->assertTrue($result);

        // Create a slot merging slot 1 and 2 as should be done by the MergedSlotBag
        $slot34 = $slot3->merge($slot4);

        //Assert the state of the MergedSlotBag
        $this->assertEquals(4, $mergedSlotBag->count());
        $this->assertTrue($mergedSlotBag->contains($slot34));
        $this->assertFalse($mergedSlotBag->contains($slot4));
        $this->assertTrue($mergedSlotBag->contains($slot1));
        $this->assertTrue($mergedSlotBag->contains($slot2));
        $this->assertTrue($mergedSlotBag->contains($slot5));

        // Remove a slot that exists
        $this->assertTrue($mergedSlotBag->removeOne($slot34));

        // Assert that the removed slot is no longer in the calendar
        $this->assertFalse($mergedSlotBag->contains($slot34));

        // Remove a slot that does not exist
        $nonexistentSlot = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 13:00:00'),
            1800
        );
        // The result will be true, no slot in the window of $nonexistentSlot,
        // so the time is empty on the bag
        $result = $mergedSlotBag->removeOne($nonexistentSlot);
        $this->assertFalse($result);

        // Assert that the remaining slots still exist in the calendar
        $this->assertEquals(3, $mergedSlotBag->count());
        $this->assertTrue($mergedSlotBag->contains($slot1));
        $this->assertTrue($mergedSlotBag->contains($slot2));
        $this->assertTrue($mergedSlotBag->contains($slot5));
    }

    /**
     * @return void
     */
    public function testRemoveWithOverlappingSlot()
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

        // Create the Meged slot bag
        $mergedSlotBag = new MergedSlotBag($window);

        // Add slots 1 and 2 to the bag
        $result = $mergedSlotBag->addOne($slot1);
        $this->assertTrue($result);

        $result = $mergedSlotBag->addOne($slot2);
        $this->assertTrue($result);

        $this->assertEquals('2023-07-01 06:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(1, $mergedSlotBag->count());

        //Remove the slot between 6:30 and 7am
        $result = $mergedSlotBag->removeOne($slot3_to_remove);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:00:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $mergedSlotBag->count());

        // Create a new timeslot to remove, this time the slot "cuts"
        // the end of the first slot in the bag and the begging of the
        // second slot in the bag.
        $slot4_to_remove = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:05:00'),
            3600
        );

        $result = $mergedSlotBag->removeOne($slot4_to_remove);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:05:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:05:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $mergedSlotBag->count());

        //Este se queda en medio de los dos que ya teniamos de antes
        $slot5 = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:30:00'),
            1800
        );

        $result = $mergedSlotBag->addOne($slot5);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:05:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:30:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:00:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:05:00', $mergedSlotBag[2]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $mergedSlotBag[2]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(3, $mergedSlotBag->count());

        // Este va a recortar el final del primero, se va a comer el segundo entero y le va a cortar el principio al tercero
        $slot6_to_remove = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:03:00'),
            3600 + 60 * 4
        );

        $result = $mergedSlotBag->removeOne($slot6_to_remove);

        // Verify that now we have two slots with the right duration
        $this->assertTrue($result);
        $this->assertEquals('2023-07-01 06:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 06:03:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 07:07:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 08:00:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $mergedSlotBag->count());
    }

    /**
     * @return void
     */
    public function testRemoveSlotDuration()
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

        // Create the calendar
        $mergedSlotBag = new MergedSlotBag($window);

        // Add the slots to the calendar
        $result = $mergedSlotBag->addOne($slot1);
        $this->assertTrue($result);
        $result = $mergedSlotBag->addOne($slot2);
        $this->assertTrue($result);
        $this->assertEquals(3600, $mergedSlotBag->getAssignedTime());

        $result = $mergedSlotBag->removeOne($slot2);
        $this->assertTrue($result);
        $this->assertEquals(1800, $mergedSlotBag->getAssignedTime());
    }

    /**
     * @return void
     */
    public function testRemoveSlotDurationOverlap()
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
            CarbonImmutable::parse('2023-07-01 07:00:00'),
            1800
        );

        $cutter = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 06:15:00'),
            3600
        );

        // Create the calendar
        $mergedSlotBag = new MergedSlotBag($window);
        $mergedSlotBag->addOne($slot1);
        $mergedSlotBag->addOne($slot2);
        $this->assertEquals(3600, $mergedSlotBag->getAssignedTime());

        $result = $mergedSlotBag->removeOne($cutter);
        $this->assertTrue($result);
        $this->assertEquals(1800, $mergedSlotBag->getAssignedTime());
    }

    /**
     * @return void
     */
    public function testFromSlotListReturnsMergedSlotBagInstance()
    {
        $slotList = [
            new TimeSlot(CarbonImmutable::parse('2023-07-01 09:00:00'), 3600),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 10:00:00'), 1800),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 11:00:00'), 7200),
        ];

        $mergedSlotBag = MergedSlotBag::fromSlotList($slotList);

        $this->assertInstanceOf(MergedSlotBag::class, $mergedSlotBag);
        $this->assertEquals('2023-07-01 09:00:00', $mergedSlotBag->getWindow()->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 13:00:00', $mergedSlotBag->getWindow()->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 09:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 11:00:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 13:00:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));

        $emptyBag = MergedSlotBag::fromSlotList([]);
        $this->assertNull($emptyBag);
    }
}
