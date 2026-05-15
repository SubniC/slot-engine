<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\MergedSlotBag;
use SlotEngine\SlotBag;
use SlotEngine\SlotProcessor;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class SlotProcessorTest extends TestCase
{
    // TODO: Ahora las funciones invert y merge tienen mas parametros que estan sin probar
    //  las dos tienen un parametro $class que indica la clase de de salida de la operacion (tipo de slotbag)
    //  y la de invert tiene un paraemtro $addTags que permite añadir tags a los slots invertidos.
    //  todo esto está sin probar

    protected SlotProcessor $processor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->processor = new SlotProcessor();
    }

    /**
     * @return void
     */
    /**
     * @return void
     */
    public function testInvertSlotBagWithSingleSlotBagShouldGenerateCorrectSlotBag()
    {
        $slotBag = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                3600 * 3
            )
        );
        $slotBag->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 09:00:00'),
            3600
        ));

        $emptyWindowsBag = $this->processor->invertSlotBags($slotBag);

        $expectedSlotBag = new MergedSlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                3600 * 3
            )
        );
        $expectedSlotBag->addMany(
            [
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 08:00:00'),
                    3600
                ),
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 10:00:00'),
                    3600
                ),
            ]
        );

        $this->assertTrue($expectedSlotBag->equals($emptyWindowsBag));
    }

    /**
     * @return void
     */
    /**
     * @return void
     */
    public function testInvertSlotBagWithMultipleSlotBagsShouldGenerateCorrectSlotBag()
    {
        $slotBag1 = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                14400
            )
        );
        $slotBag1->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 09:00:00'),
            3600
        ));

        $slotBag2 = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 10:00:00'),
                7200
            )
        );
        $slotBag2->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 11:00:00'),
            3600
        ));

        $emptyWindowsBag = $this->processor->invertSlotBags([$slotBag1, $slotBag2]);
        $this->assertInstanceOf(MergedSlotBag::class, $emptyWindowsBag);

        $expectedSlotBag = new MergedSlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                14400
            )
        );
        $expectedSlotBag->addMany(
            [
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 08:00:00'),
                    3600
                ),
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 10:00:00'),
                    3600
                ),
            ]
        );

        $this->assertTrue($expectedSlotBag->equals($emptyWindowsBag));

        //Add some overlapping, EmptyWindows are always automerged.
        $slotBag1->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 10:45:00'),
            1800
        ));

        $expectedSlotBag = new MergedSlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                14400
            )
        );
        $expectedSlotBag->addMany(
            [
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 08:00:00'),
                    3600
                ),
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 10:00:00'),
                    2700
                ),
            ]
        );

        $emptyWindowsBag = $this->processor->invertSlotBags([$slotBag1, $slotBag2]);
        $this->assertInstanceOf(MergedSlotBag::class, $emptyWindowsBag);

        $this->assertTrue($expectedSlotBag->equals($emptyWindowsBag));
    }

    /**
     * @return void
     */
    /**
     * @return void
     */
    public function testInvertSlotBagWorksOnLimits()
    {
        // Create an slot bag with a slot tha is occupying it fully
        $slotBag = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                3600 * 2
            )
        );
        $slotBag->addOne($slotBag->getWindow());

        //Make sure we have one slot on the bag
        $this->assertEquals(1, $slotBag->count());
        $this->assertEquals(100, $slotBag->getUsagePercent());

        //Invert the bag, everything should be available
        $interved_slotbag = $this->processor->invertSlotBags($slotBag);

        // so no slot is inside
        $this->assertEquals(0, $interved_slotbag->count());
        $this->assertEquals(0, $interved_slotbag->getUsagePercent());

        // Add two slots to the bag that makes it full
        $interved_slotbag->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 08:00:00'),
            3600
        ));

        $this->assertEquals(50, $interved_slotbag->getUsagePercent());

        $interved_slotbag->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 09:00:00'),
            3600
        ));

        $this->assertEquals(1, $interved_slotbag->count());
        $this->assertEquals(100, $interved_slotbag->getUsagePercent());

        //Invert the bag, everything should be available
        $interved_slotbag = $this->processor->invertSlotBags($interved_slotbag);

        // so no slot is inside
        $this->assertEquals(0, $interved_slotbag->count());
        $this->assertEquals(0, $interved_slotbag->getUsagePercent());

        // reinvert the emptybag, it must produce a full slotbag with one slot.
        $re_interved_slotbag = $this->processor->invertSlotBags($interved_slotbag);

        $this->assertEquals(1, $re_interved_slotbag->count());
        $this->assertEquals($re_interved_slotbag->getWindow()->getDuration(), $re_interved_slotbag[0]->getDuration());
        $this->assertEquals(100, $re_interved_slotbag->getUsagePercent());

    }

    /**
     * @return void
     */
    /**
     * @return void
     */
    public function testMergeSlotBagsWithSingleSlotBagShouldMergeCorrectly()
    {
        $slotBag = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                14400
            )
        );
        $slotBag->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 09:00:00'),
            3600
        ));
        $slotBag->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 11:00:00'),
            3600
        ));
        $slotBag->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 09:45:00'),
            1800
        ));

        $mergedBag = $this->processor->mergeSlotBags($slotBag);

        $expectedSlotBag = new MergedSlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                14400
            )
        );
        $expectedSlotBag->addMany(
            [
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 09:00:00'),
                    4500
                ),
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 11:00:00'),
                    3600
                ),
            ]
        );

        $this->assertTrue($expectedSlotBag->equals($mergedBag));
    }

    /**
     * @return void
     */
    /**
     * @return void
     */
    public function testMergeSlotBagsWithMultipleSlotBagsShouldMergeCorrectly()
    {
        $slotBag1 = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                7200
            )
        );
        $slotBag1->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 09:00:00'),
            3600
        ));

        $slotBag2 = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 10:00:00'),
                7200
            )
        );
        $slotBag2->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 11:00:00'),
            3600
        ));

        $mergedBag = $this->processor->mergeSlotBags([$slotBag1, $slotBag2]);

        $expectedSlotBag = new MergedSlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                14400
            )
        );
        $expectedSlotBag->addMany(
            [
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 09:00:00'),
                    3600
                ),
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 11:00:00'),
                    3600
                ),
            ]
        );

        $this->assertTrue($expectedSlotBag->equals($mergedBag));
    }

    /**
     * @return void
     */
    /**
     * @return void
     */
    public function testMergeSlotBagsWithSingleNullShouldReturnNull()
    {
        $mergedBag = $this->processor->mergeSlotBags([null]);
        $this->assertNull($mergedBag);
    }

    /**
     * @return void
     */
    /**
     * @return void
     */
    public function testMergeSlotBagsWithMultipleSlotBagsAndNullShouldMergeCorrectly()
    {
        $slotBag1 = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                7200
            )
        );
        $slotBag1->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 09:00:00'),
            3600
        ));

        $slotBag2 = new SlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 10:00:00'),
                7200
            )
        );
        $slotBag2->addOne(new TimeSlot(
            CarbonImmutable::parse('2022-01-01 11:00:00'),
            3600
        ));

        $mergedBag = $this->processor->mergeSlotBags([$slotBag1, null, $slotBag2, null]);

        $expectedSlotBag = new MergedSlotBag(
            new TimeSlot(
                CarbonImmutable::parse('2022-01-01 08:00:00'),
                14400
            )
        );
        $expectedSlotBag->addMany(
            [
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 09:00:00'),
                    3600
                ),
                new TimeSlot(
                    CarbonImmutable::parse('2022-01-01 11:00:00'),
                    3600
                ),
            ]
        );

        $this->assertTrue($expectedSlotBag->equals($mergedBag));
    }
}
