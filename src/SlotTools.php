<?php

declare(strict_types=1);

namespace SlotEngine;

use SlotEngine\Interfaces\ISlotBag;
use SlotEngine\Interfaces\ITimeWindow;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableStyle;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Helper tools to work with SlotBags
 */
class SlotTools
{
    private int $startColumnWidth = 24;

    private int $endColumnWidth = 24;

    private int $durationColumnWidth = 10;

    private int $headerWidth = 66;

    /**
     * Prints the appointment list of time slots.
     *
     * @param  TimeSlot[]|ISlotBag  $slots  The array of time slots to print.
     * @param  string  $title  The title of the appointment list.
     */
    public function printAppointmentList(array|ISlotBag $slots, string $title = 'SchedulerService'): void
    {
        echo self::asAppointmentListString($slots, $title);
    }

    /**
     * Generates the list on a string
     */
    public function asAppointmentListString(array|ISlotBag $slots, string $title = 'SchedulerService'): string
    {
        //TODO: Añadir los tags!
        $output = "\n| ".$title."\n";
        if ($slots instanceof ISlotBag) {
            $windowStart = $slots->getWindow()->getStart();
            $windowEnd = $slots->getWindow()->getEnd();
            $output .= '| from: '.$windowStart->format('Y-m-d H:i:s').' to: '.$windowEnd->format('Y-m-d H:i:s')."\n";
            $output .= '| with: '.count($slots)." slots\n";
        }

        $output .= str_repeat('-', $this->headerWidth)."\n";
        $output .= str_pad('| Start', $this->startColumnWidth).' | ';
        $output .= str_pad('End', $this->endColumnWidth).' | ';
        $output .= str_pad('Duration', $this->durationColumnWidth)." |\n";
        $output .= str_repeat('-', $this->headerWidth)."\n";

        if (! count($slots)) {
            $output .= "|  No slots booked.\n";

            return $output."\n";
        }

        foreach ($slots as $slot) {
            $output .= str_pad('| '.$slot->getStart()->format('Y-m-d H:i:s'), $this->startColumnWidth).' | ';
            $output .= str_pad($slot->getEnd()->format('Y-m-d H:i:s'), $this->endColumnWidth).' | ';
            $output .= str_pad((string) $slot->getDuration(), $this->durationColumnWidth)." |\n";
        }
        $output .= str_repeat('-', $this->headerWidth)."\n";

        return $output."\n";
    }

    /**
     * Returns the time slots Gantt chart as a string.
     *
     * @param  array  $blockedSlots  Array of blocked slots.
     * @param  array  $availableSlots  Array of available slots.
     * @param  TimeSlot  $timeWindow  Time window object.
     * @return string The time slots Gantt chart as a string.
     */
    public function asGanttString(array $blockedSlots, array $availableSlots, TimeSlot $timeWindow, int $cellWidth = 15): string
    {
        $output = new BufferedOutput();
        self::buildGanttTable($output, $blockedSlots, $availableSlots, $timeWindow, $cellWidth);

        return $output->fetch();
    }

    /**
     * Prints the time slots Gantt chart to the console output.
     *
     * @param  array  $blockedSlots  Array of blocked slots.
     * @param  array  $availableSlots  Array of available slots.
     * @param  TimeSlot  $timeWindow  Time window object.
     */
    public function printGantt(array $blockedSlots, array $availableSlots, TimeSlot $timeWindow, int $cellWidth = 15): void
    {
        $output = new ConsoleOutput();
        self::buildGanttTable($output, $blockedSlots, $availableSlots, $timeWindow, $cellWidth);
    }

    /**
     * Builds the time slots Gantt chart table.
     *
     * @param  OutputInterface  $output  Console output instance.
     * @param  array  $blockedSlots  Array of blocked slots.
     * @param  array  $availableSlots  Array of available slots.
     * @param  TimeSlot  $timeWindow  Time window object.
     */
    private function buildGanttTable(OutputInterface $output, array $blockedSlots, array $availableSlots, TimeSlot $timeWindow, int $cellWidth = 15): void
    {
        $table = new Table($output);
        $table->setStyle('box-double');
        $table->setColumnStyle(0, (new TableStyle())->setPadType(STR_PAD_LEFT));

        // Calculate the duration in seconds of each time interval (15 minutes)
        $intervalSeconds = $cellWidth * 60;

        // Combine blocked and available slots into a new list without modifying the original ones
        $slots = array_merge($blockedSlots, $availableSlots);

        // Sort the slots by start time
        usort($slots, function ($slot1, $slot2) {
            return $slot1->compareStart($slot2);
        });

        $charPerCell = 6;

        // Calculate the number of intervals in the time window
        $numIntervals = $timeWindow->getDuration() / $intervalSeconds;

        // Calculate the total width required to display all the intervals
        $totalWidth = $numIntervals * $charPerCell; // Each interval occupies 2 characters in width

        if ($output instanceof ConsoleOutput) {
            // Calculate the maximum width of the console
            $consoleWidth = (int) exec('tput cols');
            $numColumns = min(floor($consoleWidth / $charPerCell), $numIntervals);
        } else {
            $consoleWidth = 0;
            $numColumns = $numIntervals;
        }
        // Calculate the number of columns that can be shown within the maximum console width

        // Build the matrix with the slot rows
        $rows = [];
        foreach ($slots as $slot) {
            $startInterval = abs($timeWindow->getStart()->diffInSeconds($slot->getStart())) / $intervalSeconds;
            $endInterval = abs($timeWindow->getStart()->diffInSeconds($slot->getEnd())) / $intervalSeconds;

            $row = [];

            // Add the start time - end time in the column 0
            $startDateTime = $slot->getStart()->format('Y-m-d H:i');
            $endDateTime = $slot->getEnd()->format('H:i');
            $row[0] = $startDateTime.' - '.$endDateTime;

            // Check if the slot is a blocked slot or an available slot
            $color = 'green';
            foreach ($blockedSlots as $bloqueo) {
                if ($slot->equals($bloqueo)) {
                    $color = 'red';
                    break;
                }
            }

            for ($i = 0; $i < $numColumns; $i++) {
                $row[] = ($i >= $startInterval && $i < $endInterval) ? '<fg='.$color.'>■■</>' : '';
            }
            $rows[] = $row;
        }

        // Build the header row
        $headerRow = [''];
        for ($i = 0; $i < $numColumns; $i++) {
            $headerRow[] = '<bg=blue;options=bold>'.($i + 1).'</>';
        }
        $table->setHeaders($headerRow);

        // Add the rows to the table
        foreach ($rows as $row) {
            $table->addRow($row);
        }

        // Print the distribution message
        $startTime = $timeWindow->getStart()->format('Y-m-d H:i:s');
        $endTime = $timeWindow->getEnd()->format('Y-m-d H:i:s');
        $legendMessage = 'Distribution of hours from '.$startTime.' to '.$endTime.' in slots of '.$cellWidth.' minutes, total window time of '.$timeWindow->getEnd()->longAbsoluteDiffForHumans($timeWindow->getStart(), 1);
        $output->writeln("\n".$legendMessage);

        // Render the table
        $table->render();

        // Check if the table has been truncated and display the corresponding message
        if ($numColumns < $numIntervals) {
            $output->writeln('The table has been truncated, '.($numIntervals - $numColumns).' columns are missing');
        }
        $truncatedColumns = $numColumns.'/'.$numIntervals;
        $truncatedWidth = $totalWidth.' total required characters';
        $currentWidth = $consoleWidth.' current console width';
        $output->writeln('Displaying '.$truncatedColumns.' columns, '.$truncatedWidth.', '.$currentWidth);
    }

    /**
     * Generates a random filled slotbag
     */
    public function generateRandomSlotBag(CarbonInterface $start, CarbonInterface $end, int $fillPercentage): SlotBag
    {
        // Validar que el porcentaje esté en el rango de 0 a 100.
        if ($fillPercentage < 0 || $fillPercentage > 100) {
            throw new InvalidArgumentException('El porcentaje de llenado debe estar en el rango de 0 a 100.');
        }

        $start = $start->toImmutable();
        $end = $end->toImmutable();

        // Calcular la duración total en segundos.
        $duration = (int) abs($end->diffInSeconds($start));

        // Calcular la cantidad de segundos que deben estar ocupados.
        $totalSeconds = $duration * ($fillPercentage / 100);

        // Crear una colección para almacenar los slots generados.
        $slots = [];

        //TODO: No podemos usar el metodo generateRandomTimeSlot() de esta misma clase?

        // Generar slots aleatorios hasta alcanzar el porcentaje de llenado.
        $occupiedSeconds = 0;
        while ($occupiedSeconds < $totalSeconds) {
            // Generar una duración aleatoria para el slot (entre 1 y la mitad del tiempo restante).
            $maxSlotDuration = (int) min($totalSeconds - $occupiedSeconds, 3600 * 2);
            $randomDuration = rand(300, $maxSlotDuration);

            // Calcular el inicio del slot dentro de la ventana.
            $slotStart = $start->addSeconds(rand(0, $duration - $randomDuration));

            // Agregar el slot a la colección.
            $slots[] = TimeSlot::make($slotStart->toImmutable(), $randomDuration);

            // Actualizar los segundos ocupados.
            $occupiedSeconds += $randomDuration;
        }
        $bag = new SlotBag(TimeSlot::make($start->toImmutable(), (int) abs($end->diffInSeconds($start))));
        $bag->addMany($slots);

        return $bag;
    }

    //TODO: Esto es un metodo de apoyo sin testing, revisar!

    /**
     * Discretizes a time window into candidate fixed-duration TimeSlots
     * aligned to a regular step.
     *
     * Emits slots at `$window.start + N * $stepSeconds` of size `$durationSeconds`
     * while `start + duration <= window.end`. Useful for proposing appointment
     * candidates inside a free interval.
     *
     * @param  ITimeWindow  $window           The window to discretize.
     * @param  int          $stepSeconds      Step between consecutive candidate starts (>0).
     * @param  int          $durationSeconds  Duration of each emitted candidate (>0).
     * @param  array        $tags             Tags forwarded to every emitted slot.
     * @param  mixed        $payload          Payload forwarded to every emitted slot.
     * @return TimeSlot[]   The candidate slots (possibly empty).
     *
     * @throws InvalidArgumentException If $stepSeconds or $durationSeconds are not positive.
     */
    public static function discretize(
        ITimeWindow $window,
        int $stepSeconds,
        int $durationSeconds,
        array $tags = [],
        mixed $payload = null,
    ): array {
        if ($stepSeconds <= 0) {
            throw new InvalidArgumentException('stepSeconds must be greater than 0.');
        }
        if ($durationSeconds <= 0) {
            throw new InvalidArgumentException('durationSeconds must be greater than 0.');
        }

        $candidates = [];
        $cursor = $window->getStart();
        $end = $window->getEnd();

        while ($cursor->addSeconds($durationSeconds) <= $end) {
            $candidates[] = new TimeSlot($cursor, $durationSeconds, $tags, $payload);
            $cursor = $cursor->addSeconds($stepSeconds);
        }

        return $candidates;
    }

    /**
     * Generate a random TimeSlot between two CarbonInterface dates.
     *
     * @param  CarbonInterface  $start  Start date.
     * @param  CarbonInterface  $end  End date.
     * @param  int  $minDuration  Minimum duration in seconds. Default to 300 seconds (5 minutes).
     * @param  int  $maxDuration  Maximum duration in seconds. Default to 8 hours.
     * @return TimeSlot
     *
     * @throws \Exception
     */
    public static function generateRandomTimeSlot(CarbonInterface $start, CarbonInterface $end, int $minDuration = 300, int $maxDuration = 28800): ITimeWindow
    {
        // Asegurarse de que $start es anterior a $end
        if ($start->greaterThan($end)) {
            throw new InvalidArgumentException('Start date must be earlier than end date.');
        }

        // Verificar que los valores de duración sean coherentes
        if ($minDuration > $maxDuration) {
            throw new InvalidArgumentException('Minimum duration must be less than or equal to maximum duration.');
        }

        // Calcular la diferencia total en segundos entre las dos fechas
        $totalSeconds = (int) abs($start->diffInSeconds($end));

        // Asegurarse de que haya suficiente espacio para el mínimo
        if ($totalSeconds < $minDuration) {
            throw new InvalidArgumentException('The difference between start and end is less than the minimum duration.');
        }

        // Limitar la duración máxima al total de segundos disponible
        $maxDuration = min($maxDuration, $totalSeconds);

        // Obtener un inicio aleatorio en segundos desde la fecha de inicio
        $randomStartSeconds = random_int(0, $totalSeconds - $minDuration);

        // Obtener una duración aleatoria en segundos, acotada por las duraciones mínima y máxima
        $randomDurationSeconds = random_int($minDuration, min($maxDuration, $totalSeconds - $randomStartSeconds));

        // Crear el TimeSlot aleatorio
        $randomStartTime = $start->addSeconds($randomStartSeconds);

        return new TimeSlot($randomStartTime, $randomDurationSeconds);
    }

    //TODO: Este emtodo no tiene tests y es mas de debug que otra cosa, aunque se podria incorporar a la clase
    // SlotBag si lo hacemos "inline" es decir, si calculamos su valor cada vez que cambia la bolsa y tenemos
    // un valor siempre precalculado en lugar de tener que iterarla entera.

    public function calculateFragmentationRate(ISlotBag $slotBag): float
    {
        $fragmentCount = 0;
        $totalSlots = count($slotBag);

        // Comprobar el espacio entre el inicio de la SlotBag y el primer TimeSlot
        if ($totalSlots > 0 && $slotBag[0]->compareStart($slotBag->getWindow()) > 0) {
            $fragmentCount++;
        }

        // Comprobar el espacio entre los TimeSlots
        for ($i = 0; $i < $totalSlots - 1; $i++) {
            if ($slotBag[$i]->distanceTo($slotBag[$i + 1]) > 0) {
                $fragmentCount++;
            }
        }

        // Comprobar el espacio entre el último TimeSlot y el final de la SlotBag
        if ($totalSlots > 0 && $slotBag[$totalSlots - 1]->compareEnd($slotBag->getWindow()) < 0) {
            $fragmentCount++;
        }

        // Si no hay slots, consideramos que toda la SlotBag es un fragmento
        if ($totalSlots == 0) {
            $fragmentCount = 1;
        }

        // Normalizamos la métrica para que esté entre 0 y 1
        $maxFragments = $totalSlots + 1;

        return $fragmentCount / $maxFragments;
    }
}
