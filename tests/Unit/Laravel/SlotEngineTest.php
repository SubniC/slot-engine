<?php

namespace SlotEngine\Tests\Unit\Laravel;

use SlotEngine\Interfaces\ISlotBag;
use SlotEngine\Interfaces\ITimeWindow;
use SlotEngine\Laravel\Facades\SlotEngineFacade;
use SlotEngine\Laravel\SlotEngine;
use SlotEngine\MergedSlotBag;
use SlotEngine\SlotBag;
use SlotEngine\TimeSlot;
use BadMethodCallException;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\BindingResolutionException;
use Tests\TestCase;

class SlotEngineTest extends TestCase
{
    protected SlotEngine $slotEngine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->slotEngine = $this->app->make(SlotEngine::class);
    }

    /**
     * @return void
     *
     * @throws BindingResolutionException
     */
    public function testMakeTimeSlot()
    {
        $timeSlot = $this->slotEngine->makeSlot(Carbon::now(), 3600);
        $this->assertInstanceOf(ITimeWindow::class, $timeSlot);
    }

    /**
     * @return void
     *
     * @throws BindingResolutionException
     */
    public function testMakeSlotBag()
    {
        $slotBag = $this->slotEngine->makeBag(Carbon::now(), 3600);
        $this->assertInstanceOf(SlotBag::class, $slotBag);
    }

    /**
     * @return void
     *
     * @throws BindingResolutionException
     */
    public function testMakeMergedSlotBag()
    {
        $mergedSlotBag = $this->slotEngine->makeMerged(Carbon::now(), 3600);
        $this->assertInstanceOf(MergedSlotBag::class, $mergedSlotBag);
    }

    /**
     * @return void
     */
    public function testCallValidMethodOnSlotProcessor()
    {
        $sb = $this->app->make(SlotBag::class);
        $msb = $this->app->make(MergedSlotBag::class);
        $result = $this->slotEngine->invertSlotBags([$sb, $msb]);
        $this->assertInstanceOf(MergedSlotBag::class, $result);
    }

    /**
     * @return void
     */
    public function testCallValidMethodOnSlotTools()
    {
        $result = $this->slotEngine->asAppointmentListString($this->app->make(SlotBag::class));
        $this->assertIsString($result);
    }

    /**
     * @return void
     */
    public function testCallInvalidMethod()
    {
        $this->expectException(BadMethodCallException::class);
        $this->slotEngine->someInvalidMethod();
    }

    /**
     * @return void
     */
    public function testFacadeIntegration()
    {
        $this->assertInstanceOf(SlotEngine::class, SlotEngineFacade::getFacadeRoot());

        $timeSlot = SlotEngineFacade::makeSlot(Carbon::now(), 3600);
        $this->assertInstanceOf(ITimeWindow::class, $timeSlot);

        $result = SlotEngineFacade::asAppointmentListString($this->app->make(SlotBag::class));
        $this->assertIsString($result);

        $this->expectException(BadMethodCallException::class);
        SlotEngineFacade::someInvalidMethod();
    }

    /**
     * @return void
     */
    public function testBagFromArray()
    {
        $slotList = [
            new TimeSlot(CarbonImmutable::parse('2023-07-01 09:00:00'), 3600),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 10:00:00'), 1800),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 11:00:00'), 7200),
        ];

        // CASO 1: Calcula la ventana de los slots
        $mergedSlotBag = $this->slotEngine->bagFromArray($slotList);
        $this->assertInstanceOf(SlotBag::class, $mergedSlotBag);
        $this->assertEquals('2023-07-01 09:00:00', $mergedSlotBag->getWindow()->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 13:00:00', $mergedSlotBag->getWindow()->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(3, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 09:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 11:00:00', $mergedSlotBag[2]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 13:00:00', $mergedSlotBag[2]->getEnd()->format('Y-m-d H:i:s'));

        // CASO 2: sin slots
        $emptyBag = $this->slotEngine->bagFromArray();
        $this->assertNull($emptyBag);

        // CASO 3: Con una ventana predefinida parcial
        $window = new TimeSlot(CarbonImmutable::parse('2023-07-01 09:30:00'), 5400);
        $mergedSlotBag = $this->slotEngine->bagFromArray($slotList, $window);
        $this->assertInstanceOf(SlotBag::class, $mergedSlotBag);
        $this->assertEquals('2023-07-01 09:30:00', $mergedSlotBag->getWindow()->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 11:00:00', $mergedSlotBag->getWindow()->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(1, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
    }

    /**
     * @return void
     */
    public function testMergedBagFromArray()
    {
        // CASO 1: Calcula la ventana de los slots
        $slotList = [
            new TimeSlot(CarbonImmutable::parse('2023-07-01 09:00:00'), 3600),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 10:00:00'), 1800),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 11:00:00'), 7200),
        ];

        $mergedSlotBag = $this->slotEngine->mergedFromArray($slotList);
        $this->assertInstanceOf(ISlotBag::class, $mergedSlotBag);
        $this->assertEquals('2023-07-01 09:00:00', $mergedSlotBag->getWindow()->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 13:00:00', $mergedSlotBag->getWindow()->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(2, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 09:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 11:00:00', $mergedSlotBag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 13:00:00', $mergedSlotBag[1]->getEnd()->format('Y-m-d H:i:s'));

        // CASO 2: sin slots
        $emptyBag = $this->slotEngine->mergedFromArray();
        $this->assertNull($emptyBag);

        // CASO 3: Con una ventana predefinida parcial
        $window = new TimeSlot(CarbonImmutable::parse('2023-07-01 10:00:00'), 3600);
        $mergedSlotBag = $this->slotEngine->mergedFromArray($slotList, $window);
        $this->assertInstanceOf(MergedSlotBag::class, $mergedSlotBag);
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag->getWindow()->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 11:00:00', $mergedSlotBag->getWindow()->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(1, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 10:00:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));

        // CASO 4: Con una ventana predefinida parcial y permitiendo parciales
        $window = new TimeSlot(CarbonImmutable::parse('2023-07-01 09:30:00'), 5400);
        $mergedSlotBag = $this->slotEngine->mergedFromArray($slotList, $window, true);
        $this->assertInstanceOf(MergedSlotBag::class, $mergedSlotBag);
        $this->assertEquals('2023-07-01 09:30:00', $mergedSlotBag->getWindow()->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 11:00:00', $mergedSlotBag->getWindow()->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals(1, $mergedSlotBag->count());
        $this->assertEquals('2023-07-01 09:30:00', $mergedSlotBag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2023-07-01 10:30:00', $mergedSlotBag[0]->getEnd()->format('Y-m-d H:i:s'));
    }
}
