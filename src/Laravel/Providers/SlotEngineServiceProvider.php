<?php

namespace SlotEngine\Laravel\Providers;

use SlotEngine\Interfaces\ITimeWindow;
use SlotEngine\Laravel\Facades\SlotEngineFacade;
use SlotEngine\Laravel\SlotEngine;
use SlotEngine\MergedSlotBag;
use SlotEngine\SlotBag;
use SlotEngine\SlotProcessor;
use SlotEngine\SlotTools;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;

class SlotEngineServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SlotProcessor::class, SlotProcessor::class);
        $this->app->singleton(SlotTools::class, SlotTools::class);

        $this->app->singleton(SlotEngine::class, function (Application $app) {
            $processor = $app->make(SlotProcessor::class);
            $tools = $app->make(SlotTools::class);

            return new SlotEngine($app, $processor, $tools);
        });

        $this->app->bind(TimeSlot::class, function (Application $app, array $parameters = []) {
            $start = $parameters['start'] ?? CarbonImmutable::now()->startOfDay();
            $duration = $parameters['duration'] ?? 24 * 3600;

            return new TimeSlot($start, $duration);
        });

        $this->app->bind(MergedSlotBag::class, function (Application $app, array $parameters = []) {
            $window = $this->parseWindowForSlotBag($parameters, $app);

            return new MergedSlotBag($window);
        });

        $this->app->bind(SlotBag::class, function (Application $app, array $parameters = []) {
            $window = $this->parseWindowForSlotBag($parameters, $app);

            return new SlotBag($window);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->booting(function () {
            $loader = AliasLoader::getInstance();
            $loader->alias('SlotEngine', SlotEngineFacade::class);
        });
    }

    /**
     * @return mixed
     *
     * @throws BindingResolutionException
     */
    private function parseWindowForSlotBag(array $parameters, Application $app): ITimeWindow
    {
        if (array_key_exists('window', $parameters)) {
            $parameter = $parameters['window'];
        } elseif (array_key_exists('start', $parameters) && array_key_exists('duration', $parameters)) {
            $parameter = $app->make(TimeSlot::class, ['start' => $parameters['start'], 'duration' => $parameters['duration']]);
        } else {
            $parameter = $app->make(TimeSlot::class);
        }

        return $parameter;
    }
}
