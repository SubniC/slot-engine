<?php

namespace SlotEngine\Tests\Unit;

use SlotEngine\AlgorithmFactory;
use SlotEngine\Algorithms\BestFitAlgorithm;
use SlotEngine\Algorithms\FirstFitAlgorithm;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

class AlgorithmFactoryTest extends TestCase
{
    /**
     * @return void
     */
    public function testAddAndCreateAlgorithm()
    {
        $factory = new AlgorithmFactory();

        // Register the available algorithms in the factory
        $factory->add('firstfit', FirstFitAlgorithm::class);
        $factory->add('bestfit', BestFitAlgorithm::class);

        // Get a First Fit algorithm instance
        $algorithm1 = $factory->create('firstfit');
        $this->assertInstanceOf(FirstFitAlgorithm::class, $algorithm1);

        // Get a Best Fit algorithm instance
        $algorithm2 = $factory->create('bestfit');
        $this->assertInstanceOf(BestFitAlgorithm::class, $algorithm2);

        // Requesting an unregistered algorithm throws
        $this->expectException(InvalidArgumentException::class);
        $factory->create('unknown_algorithm');
    }

    /**
     * @return void
     */
    public function testGetAvailableAlgorithms()
    {
        $factory = new AlgorithmFactory();

        $this->assertEmpty($factory->getAvailableAlgorithms());

        // Register the available algorithms in the factory
        $factory->add('firstfit', FirstFitAlgorithm::class);
        $factory->add('bestfit', BestFitAlgorithm::class);

        // Get the list of available algorithms
        $algorithms = $factory->getAvailableAlgorithms();

        // Verify the list is not empty and contains the expected names
        $this->assertNotEmpty($algorithms);
        $this->assertContains('firstfit', $algorithms);
        $this->assertContains('bestfit', $algorithms);
        $this->assertNotContains('unknown_algorithm', $algorithms);

    }

    /**
     * @return void
     */
    public function testAutoloadAlgorithms()
    {
        $factory = new AlgorithmFactory();

        // Register the available algorithms in the factory via autoload
        $factory->autoload('Algorithms');

        // Get the list of available algorithms
        $algorithms = $factory->getAvailableAlgorithms();

        // Verify the list is not empty and contains the expected names
        $this->assertNotEmpty($algorithms);
        $this->assertContains('firstfit', $algorithms);
        $this->assertContains('bestfit', $algorithms);
    }

    /**
     * @return void
     */
    public function testAddingTwiceAnAlgorithmWithTheSameNameRaiseException()
    {
        $factory = new AlgorithmFactory();
        // Register the available algorithms in the factory
        $factory->add('firstfit', FirstFitAlgorithm::class);
        // Adding the same name twice throws
        $this->expectException(LogicException::class);
        $factory->add('firstfit', FirstFitAlgorithm::class);
    }
}
