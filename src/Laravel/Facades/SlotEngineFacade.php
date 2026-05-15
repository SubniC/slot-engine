<?php

namespace SlotEngine\Laravel\Facades;

use SlotEngine\Laravel\SlotEngine;
use Illuminate\Support\Facades\Facade;

class SlotEngineFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SlotEngine::class;  // Binding name in the container
    }
}
