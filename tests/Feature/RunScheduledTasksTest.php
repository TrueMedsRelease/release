<?php

namespace Tests\Feature;

use App\Console\Commands\UpdateCurrencyRates;
use App\Http\Middleware\RunScheduledTasks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RunScheduledTasksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.web_scheduler' => true]);
        // CacheServices::CheckCountryInfo() is static and needs the database: keep it out.
        Cache::lock('web_scheduler:country-info', 86400)->get();
    }

    private function terminate(): void
    {
        (new RunScheduledTasks())->terminate(Request::create('/'), new Response());
    }

    public function test_runs_all_tasks_on_first_request(): void
    {
        Artisan::shouldReceive('call')->once()->with('trueserv:check-dns')->ordered();
        Artisan::shouldReceive('call')->once()->with('seasonal-upsell:refresh')->ordered();
        Artisan::shouldReceive('call')->once()->with('currency:update-rates')->ordered();

        $this->terminate();
    }

    public function test_runs_each_task_once_per_interval(): void
    {
        Artisan::shouldReceive('call')->times(3);

        $this->terminate();
        $this->terminate();
    }

    public function test_runs_task_again_after_its_interval(): void
    {
        Cache::forever(UpdateCurrencyRates::VERSION_KEY, now()->timestamp);
        Artisan::shouldReceive('call')->with('seasonal-upsell:refresh')->once();
        Artisan::shouldReceive('call')->with('trueserv:check-dns')->twice();

        $this->terminate();
        $this->travel(61)->seconds();
        $this->terminate();
    }

    public function test_skips_currency_update_when_rates_are_fresh(): void
    {
        Cache::forever(UpdateCurrencyRates::VERSION_KEY, now()->subHour()->timestamp);
        Artisan::shouldReceive('call')->with('trueserv:check-dns')->once();
        Artisan::shouldReceive('call')->with('seasonal-upsell:refresh')->once();
        Artisan::shouldReceive('call')->with('currency:update-rates')->never();

        $this->terminate();
    }

    public function test_failing_task_does_not_stop_the_others(): void
    {
        Artisan::shouldReceive('call')->with('trueserv:check-dns')->once()->andThrow(new \RuntimeException('down'));
        Artisan::shouldReceive('call')->with('seasonal-upsell:refresh')->once();
        Artisan::shouldReceive('call')->with('currency:update-rates')->once();

        $this->terminate();
    }

    public function test_does_nothing_when_disabled(): void
    {
        config(['app.web_scheduler' => false]);
        Artisan::shouldReceive('call')->never();

        $this->terminate();
    }
}
