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

        // Registrar los algoritmos disponibles en la factoría
        $factory->add('firstfit', FirstFitAlgorithm::class);
        $factory->add('bestfit', BestFitAlgorithm::class);

        // Obtener una instancia del algoritmo First Fit
        $algorithm1 = $factory->create('firstfit');
        $this->assertInstanceOf(FirstFitAlgorithm::class, $algorithm1);

        // Obtener una instancia del algoritmo Best Fit
        $algorithm2 = $factory->create('bestfit');
        $this->assertInstanceOf(BestFitAlgorithm::class, $algorithm2);

        // Obtener una instancia de un algoritmo no registrado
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

        // Registrar los algoritmos disponibles en la factoría
        $factory->add('firstfit', FirstFitAlgorithm::class);
        $factory->add('bestfit', BestFitAlgorithm::class);

        // Obtener la lista de algoritmos disponibles
        $algorithms = $factory->getAvailableAlgorithms();

        // Verificar que la lista de algoritmos no está vacía y contiene los nombres esperados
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

        // Registrar los algoritmos disponibles en la factoría utilizando el autoload
        $factory->autoload('Algorithms');

        // Obtener la lista de algoritmos disponibles
        $algorithms = $factory->getAvailableAlgorithms();

        // Verificar que la lista de algoritmos no está vacía y contiene los nombres esperados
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
        // Registrar los algoritmos disponibles en la factoría
        $factory->add('firstfit', FirstFitAlgorithm::class);
        // Obtener una instancia de un algoritmo no registrado
        $this->expectException(LogicException::class);
        $factory->add('firstfit', FirstFitAlgorithm::class);
    }
}
