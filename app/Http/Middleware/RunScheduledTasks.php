<?php

namespace App\Http\Middleware;

use App\Console\Commands\UpdateCurrencyRates;
use App\Services\CacheServices;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class RunScheduledTasks
{
    /** Currency rates older than this are refreshed. */
    public const CURRENCY_MAX_AGE_SECONDS = 86400;

    /** Pause between attempts while currency rates stay stale (e.g. the API is down). */
    public const CURRENCY_RETRY_SECONDS = 900;

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (!config('app.web_scheduler')) {
            return;
        }

        ignore_user_abort(true);
        set_time_limit(180);

        // Order matters: the other tasks call true-serv through the host this one picks.
        $this->every('trueserv-dns', 60, fn () => Artisan::call('trueserv:check-dns'));
        $this->every('seasonal-upsell', 3600, fn () => Artisan::call('seasonal-upsell:refresh'));
        $this->every('country-info', 86400, fn () => CacheServices::CheckCountryInfo());

        if ($this->currencyRatesStale()) {
            $this->every('currency-rates', self::CURRENCY_RETRY_SECONDS, fn () => Artisan::call('currency:update-rates'));
        }
    }

    private function every(string $name, int $seconds, Closure $task): void
    {
        if (!Cache::lock('web_scheduler:' . $name, $seconds)->get()) {
            return;
        }

        try {
            $task();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function currencyRatesStale(): bool
    {
        $updatedAt = (int) Cache::get(UpdateCurrencyRates::VERSION_KEY, 0);

        return now()->timestamp - $updatedAt >= self::CURRENCY_MAX_AGE_SECONDS;
    }
}
