<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\SlotBag;
use SlotEngine\SlotTools;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class SlotToolsTest extends TestCase
{
    protected SlotTools $tools;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tools = new SlotTools();
    }

    /**
     * @return void
     */
    public function testAsAppointmentList()
    {
        $slots = [
            new TimeSlot(CarbonImmutable::parse('2023-07-01 09:00:00'), 3600),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 10:00:00'), 7200),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 11:00:00'), 1800),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 12:00:00'), 3600),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 13:00:00'), 7200),
        ];

        $window = new TimeSlot(CarbonImmutable::parse('2023-07-01 08:00:00'), 3600 * 6);

        $expectedOutput = <<<'OUTPUT'

| calendar
------------------------------------------------------------------
| Start                  | End                      | Duration   |
------------------------------------------------------------------
| 2023-07-01 09:00:00    | 2023-07-01 10:00:00      | 3600       |
| 2023-07-01 10:00:00    | 2023-07-01 12:00:00      | 7200       |
| 2023-07-01 11:00:00    | 2023-07-01 11:30:00      | 1800       |
| 2023-07-01 12:00:00    | 2023-07-01 13:00:00      | 3600       |
| 2023-07-01 13:00:00    | 2023-07-01 15:00:00      | 7200       |
------------------------------------------------------------------


OUTPUT;

        $this->assertEquals($expectedOutput, $this->tools->asAppointmentListString($slots, 'calendar'));
    }

    /**
     * @return void
     */
    public function testAsGantt()
    {
        $blockedSlots = [
            new TimeSlot(CarbonImmutable::parse('2023-07-01 09:00:00'), 3600),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 12:00:00'), 3600),
        ];

        $availableSlots = [
            new TimeSlot(CarbonImmutable::parse('2023-07-01 10:00:00'), 7200),
            new TimeSlot(CarbonImmutable::parse('2023-07-01 13:00:00'), 7200),
        ];

        $window = new TimeSlot(CarbonImmutable::parse('2023-07-01 08:00:00'), 3600 * 7);

        $expectedOutput = <<<'OUTPUT'

Distribution of hours from 2023-07-01 08:00:00 to 2023-07-01 15:00:00 in slots of 15 minutes, total window time of 7 hours
╔══════════════════════════╤═══╤═══╤═══╤═══╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╤════╗
║                          │ 1 │ 2 │ 3 │ 4 │ 5  │ 6  │ 7  │ 8  │ 9  │ 10 │ 11 │ 12 │ 13 │ 14 │ 15 │ 16 │ 17 │ 18 │ 19 │ 20 │ 21 │ 22 │ 23 │ 24 │ 25 │ 26 │ 27 │ 28 ║
╠══════════════════════════╪═══╪═══╪═══╪═══╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╪════╣
║ 2023-07-01 09:00 - 10:00 │   │   │   │   │ ■■ │ ■■ │ ■■ │ ■■ │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    ║
║ 2023-07-01 10:00 - 12:00 │   │   │   │   │    │    │    │    │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ │    │    │    │    │    │    │    │    │    │    │    │    ║
║ 2023-07-01 12:00 - 13:00 │   │   │   │   │    │    │    │    │    │    │    │    │    │    │    │    │ ■■ │ ■■ │ ■■ │ ■■ │    │    │    │    │    │    │    │    ║
║ 2023-07-01 13:00 - 15:00 │   │   │   │   │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    │    │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ │ ■■ ║
╚══════════════════════════╧═══╧═══╧═══╧═══╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╧════╝
Displaying 28/28 columns, 168 total required characters, 0 current console width

OUTPUT;

        //        file_put_contents('testgantt.txt',SlotPrinter::asGanttString($blockedSlots, $availableSlots, $window));
        $actual = str_replace("\r\n", "\n", $this->tools->asGanttString($blockedSlots, $availableSlots, $window));
        $this->assertEquals($expectedOutput, $actual);
    }

    /**
     * @return void
     */
    public function testGenerateRandomSlotBag()
    {
        $start = CarbonImmutable::parse('2023-06-01 08:00:00');
        $end = CarbonImmutable::parse('2023-06-08 12:00:00');
        $fillPercentage = 78;

        $slotBag = $this->tools->generateRandomSlotBag($start, $end, $fillPercentage);

        $this->assertInstanceOf(SlotBag::class, $slotBag);

        // Verificar que la ventana de tiempo del SlotBag sea la esperada.
        $this->assertEquals($start, $slotBag->getWindow()->getStart());
        $this->assertEquals($end, $slotBag->getWindow()->getEnd());

        // Verificar que la suma de duraciones en el SlotBag sea igual a la duración total esperada.
        $this->assertEquals($start->diffInSeconds($end), $slotBag->getWindowTotalDuration());

        // Verificar que el porcentaje de llenado esté dentro de un margen de error del porcentaje deseado.
        $this->assertEquals($fillPercentage, $slotBag->getUsagePercent());
        $this->assertEquals($fillPercentage, $slotBag->getUsagePercent());

        // Verificar que el número de slots sea mayor que cero.
        $this->assertGreaterThan(0, $slotBag->count());
        //        $this->tools->printAppointmentList($slotBag);
    }
}
