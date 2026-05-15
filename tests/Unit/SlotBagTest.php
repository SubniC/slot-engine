<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\SlotBag;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class SlotBagTest extends TestCase
{
    public function testAddSlot()
    {
        $slotbag = new SlotBag(new TimeSlot(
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

        // Adding the first slot should succeed
        $slotbag->addOne($slot1);
        $this->assertEquals(1, $slotbag->count());

        // Adding a slot that overlaps with the first one should fail
        $slotbag->addOne($slot2);
        $this->assertEquals(2, $slotbag->count());
    }

    public function testAddSlots()
    {
        $slotbag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2678399
        ));

        $slots = [
            new TimeSlot(
                CarbonImmutable::parse('2023-07-10 08:00:00'),
                3600 // 1 hour
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-15 14:00:00'),
                7200 // 2 hours
            ),
            new TimeSlot(
                CarbonImmutable::parse('2023-07-20 10:30:00'),
                3600 // 1 hour
            ),
        ];

        // Adding the first two slots should succeed
        $slotbag->addMany([$slots[0], $slots[1]]);
        $this->assertEquals(2, $slotbag->count());

        // Adding the third slot that overlaps with the second one should fail
        $slotbag->addMany([$slots[2]]);
        $this->assertEquals(3, $slotbag->count());
    }

    public function testAddSlotOrder()
    {
        //TODO: Falta comprobar si inserta bien en orden los registros mergeados!

        $slotBag = new SlotBag(new TimeSlot(CarbonImmutable::parse('2023-07-04'), 259200));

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

        // Añadir los slots al slotbagio
        $slotBag->addOne($slot5);
        $slotBag->addOne($slot1);
        $slotBag->addOne($slot4);
        $slotBag->addOne($slot2);
        $slotBag->addOne($slot3);

        // Obtener los slots ordenados del slotbagio
        $slots = $slotBag->getSlots();

        // Verificar que los slots están ordenados correctamente
        $expectedSlots = [$slot2, $slot1, $slot3, $slot4, $slot5];

        $this->assertEquals($expectedSlots, $slots);
    }

    public function testAddRepeatedSlot()
    {
        $slotbag = new SlotBag(new TimeSlot(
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

        // Re-adding the same slot should return false and but nothing happened
        $result = $slotbag->addOne($slot1);
        $this->assertFalse($result);
        $this->assertEquals(1, $slotbag->count());
        $this->assertEquals($slot1->getDuration(), $slotbag->getAssignedTime());

    }

    public function testAddIntersectingSlots()
    {
        $slotbag = new SlotBag(new TimeSlot(
            CarbonImmutable::parse('2023-07-01 00:00:00'),
            2678399
        ));

        $slot1 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:00:00'),
            3600 // 1 hour
        );

        $slot2 = new TimeSlot(
            CarbonImmutable::parse('2023-07-05 10:05:00'),
            3000 // 1 hour
        );

        //Los slots se intersectan
        $this->assertTrue($slot1->intersects($slot2));

        // Adding the first slot should succeed
        $result = $slotbag->addOne($slot1);

        $this->assertTrue($result);
        $this->assertEquals(1, $slotbag->count());

        $result2 = $slotbag->addOne($slot2);
        $this->assertTrue($result2);
        $this->assertEquals(2, $slotbag->count());

    }

    public function testAddSlotOutOfTheWindow()
    {
        $slotbag = new SlotBag(new TimeSlot(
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

    public function testRemoveSlot()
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
            CarbonImmutable::parse('2023-07-01 12:00:00'),
            1800
        );

        // Create the slotBag
        $slotBag = new SlotBag($window);

        // Add the slots to the slotBag
        $slotBag->addOne($slot1);
        $slotBag->addOne($slot2);
        $slotBag->addOne($slot3);

        // Assert that the slots exist in the slotBag
        $this->assertTrue($slotBag->contains($slot1));
        $this->assertTrue($slotBag->contains($slot2));
        $this->assertTrue($slotBag->contains($slot3));
        $this->assertEquals(3, $slotBag->count());

        // Remove a slot that exists
        $this->assertTrue($slotBag->removeOne($slot2));

        // Assert that the removed slot is no longer in the slotBag
        $this->assertFalse($slotBag->contains($slot2));
        $this->assertEquals(2, $slotBag->count());

        // Remove a slot that does not exist
        $nonexistentSlot = new TimeSlot(
            CarbonImmutable::parse('2023-07-01 13:00:00'),
            1800
        );
        $this->assertFalse($slotBag->removeOne($nonexistentSlot));

        // Assert that the remaining slots still exist in the slotBag
        $this->assertTrue($slotBag->contains($slot1));
        $this->assertTrue($slotBag->contains($slot3));
    }

    public function testRemoveSlotOrder()
    {
        $slotBag = new SlotBag(new TimeSlot(CarbonImmutable::parse('2023-07-04'), 259200));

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

        // Añadir los slots al $slotBag
        $slotBag->addOne($slot5);
        $slotBag->addOne($slot1);
        $slotBag->addOne($slot4);
        $slotBag->addOne($slot2);
        $slotBag->addOne($slot3);

        $slotBag->removeOne($slot1);

        // Obtener los slots del slotBag
        $slots = $slotBag->getSlots();

        // Verificar que los slots están ordenados correctamente
        $expectedSlots = [$slot2, $slot3, $slot4, $slot5];

        $this->assertEquals($expectedSlots, $slots);
    }

    public function testFromSlotListReturnsSlotBagInstance()
    {
        $slotList = [
            new TimeSlot(CarbonImmutable::parse('2023-07-01 09:00:00'), 3600),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 10:00:00'), 1800),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 11:00:00'), 7200),
        ];

        $slotBag = SlotBag::fromSlotList($slotList);

        $this->assertInstanceOf(SlotBag::class, $slotBag);
        $this->assertEquals('2023-07-01 09:00:00', $slotBag->getWindow()->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 13:00:00', $slotBag->getWindow()->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(3, $slotBag->count());

        $emptyBag = SlotBag::fromSlotList([]);
        $this->assertNull($emptyBag);
    }
}
