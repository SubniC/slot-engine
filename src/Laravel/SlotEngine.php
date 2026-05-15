<?php

declare(strict_types=1);

namespace SlotEngine\Laravel;

use SlotEngine\Interfaces\ISlotBag;
use SlotEngine\Interfaces\ITimeWindow;
use SlotEngine\MergedSlotBag;
use SlotEngine\SlotBag;
use SlotEngine\SlotProcessor;
use SlotEngine\SlotTools;
use SlotEngine\TimeSlot;
use BadMethodCallException;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;

/**
 * @mixin SlotProcessor
 * @mixin SlotTools
 *
 * @SuppressWarnings(PHPMD.ElseExpression)
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class SlotEngine
{
    protected Container $container;

    protected SlotProcessor $slotProcessor;

    protected SlotTools $slotTools;

    /**
     * Public SlotEngine constructor
     */
    public function __construct(Container $container, SlotProcessor $slotProcessor, SlotTools $slotTools)
    {
        $this->container = $container;
        $this->slotProcessor = $slotProcessor;
        $this->slotTools = $slotTools;
    }

    /**
     * @throws BindingResolutionException
     */
    public function makeSlot(?CarbonInterface $start = null, ?int $duration = null, array $tags = [], mixed $payload = null): ITimeWindow
    {
        return $this->container->make(
            TimeSlot::class,
            [
                'start' => $start,
                'duration' => $duration,
                'tags' => $tags,
                'payload' => $payload,
            ]
        );
    }

    /**
     * @throws BindingResolutionException
     */
    public function makeBag(CarbonInterface $start, int $duration): SlotBag
    {
        return $this->container->make(
            SlotBag::class,
            [
                'start' => $start,
                'duration' => $duration,
            ]
        );
    }

    /**
     * @throws BindingResolutionException
     */
    public function makeMerged(CarbonInterface $start, int $duration): MergedSlotBag
    {
        return $this->container->make(
            MergedSlotBag::class,
            [
                'start' => $start,
                'duration' => $duration,
            ]
        );
    }

    public function bagFromArray(array $slots = [], ?ITimeWindow $window = null, bool $allowPartials = false): ?SlotBag
    {
        /** @var null|SlotBag */
        return $this->fromArray(
            $slots,
            $window,
            SlotBag::class,
            $allowPartials,
        );
    }

    public function mergedFromArray(array $slots = [], ?ITimeWindow $window = null, bool $allowPartials = false): ?MergedSlotBag
    {
        /** @var null|MergedSlotBag */
        return $this->fromArray(
            $slots,
            $window,
            MergedSlotBag::class,
            $allowPartials,
        );
    }

    /**
     * @throws BindingResolutionException
     */
    public function make(CarbonInterface $start, int $duration, string $class = SlotBag::class): ISlotBag
    {
        return $this->container->make(
            $class,
            [
                'start' => $start,
                'duration' => $duration,
            ]
        );
    }

    public function fromArray(array $slots = [], ?ITimeWindow $window = null, string $class = SlotBag::class, bool $allowPartials = false): ?ISlotBag
    {
        $window = $window ?: $this->slotProcessor->calculateContainerWindow($slots);
        if ($window) {
            /** @var ISlotBag $bag */
            $bag = $this->container->makeWith($class, ['window' => $window]);
            if ($allowPartials) {
                $bag->addManyEvenPartially($slots);
            } else {
                $bag->addMany($slots);
            }

            return $bag;
        }

        return null;
    }

    /**
     * TODO: Esto no me temrina de gustar, creo que debemos quitar los mixins y las automagias
     *  y crear metodos proxy tipo invertToBag/inverToMergedBag mergeToBag/mergeToMergedBag
     *  y los que haga falta exponer, luego podemos crearle facades al SlotTools y al SlotProcessor por si
     *  se quieren usar estaticamente (especialmente practico para el slottools para depurar)
     *
     * @return mixed
     */
    public function __call($method, $arguments)
    {
        if (method_exists($this->slotProcessor, $method)) {
            return call_user_func_array([$this->slotProcessor, $method], $arguments);
        }

        if (method_exists($this->slotTools, $method)) {
            return call_user_func_array([$this->slotTools, $method], $arguments);
        }
        throw new BadMethodCallException("Method $method does not exist on SlotProcessor, SlotTools or SlotEngine.");
    }
}
