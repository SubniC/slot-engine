<?php

declare(strict_types=1);

namespace SlotEngine;

use SlotEngine\Interfaces\SchedulingAlgorithmInterface;
use InvalidArgumentException;
use LogicException;

class AlgorithmFactory
{
    /** @var SchedulingAlgorithmInterface[] The collection of algorithms. */
    private array $algorithms = [];

    /**
     * @return $this
     */
    public function autoload(string $path): self
    {
        $files = glob(__DIR__.'/'.$path.'/*.php');
        foreach ($files as $file) {
            //            require_once $file; //Necesario fuera de entorno laravel?
            $class = 'SlotEngine\\Algorithms\\'.basename($file, '.php');
            if (is_subclass_of($class, SchedulingAlgorithmInterface::class)) {
                $this->add($class::getName(), $class);
            }
        }

        return $this;
    }

    public function getAvailableAlgorithms(): array
    {
        return array_keys($this->algorithms);
    }

    public function add(string $name, string $algorithmClass): void
    {
        if (isset($this->algorithms[$name])) {
            throw new LogicException("An algorithm with the name '$name' is already registered");
        }
        $this->algorithms[$name] = $algorithmClass;
    }

    public function create(string $name): SchedulingAlgorithmInterface
    {
        if (! isset($this->algorithms[$name])) {
            throw new InvalidArgumentException("Unknown algorithm type: '$name'");
        }

        return new $this->algorithms[$name]();
    }
}
