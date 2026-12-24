<?php

namespace App\Console\Commands;

use App\Services\IwsLedger;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncIwsLedger extends Command
{
    protected $signature = 'iws:sync {--start= : First date YYYY-MM-DD} {--end= : Last date YYYY-MM-DD}';
    protected $description = 'Synchronize every IWS warehouse order location for both plants';

    public function handle(IwsLedger $ledger)
    {
        if (!Schema::hasTable('iws_movements')) {
            $this->error('IWS movement table is missing. Apply the production migrations first.');
            return 1;
        }
        if (!filled(config('iws.api_key'))) {
            $this->error('IWS API key is missing. Check MILE_API_KEY and the application configuration cache.');
            return 1;
        }
        if (empty(config('iws.locations')) || empty(config('iws.engine')) || empty(config('iws.stamping'))) {
            $this->error('IWS location configuration is missing. Refresh the Laravel configuration cache.');
            return 1;
        }

        $timezone = config('ledger.timezone', 'Asia/Jakarta');
        $end = $this->option('end') ? Carbon::parse($this->option('end'), $timezone) : now($timezone);
        $explicitRange = $this->option('start') !== null || $this->option('end') !== null;
        $start = $this->option('start') ? Carbon::parse($this->option('start'), $timezone)
            : $end->copy()->startOfMonth()->min($end->copy()->subDay()->startOfDay());
        if ($start->gt($end)) {
            $this->error('Start must be before end.');
            return 1;
        }
        $this->info('IWS movement synchronization started at '.now($timezone)->toDateTimeString().' WIB ('.$start->toDateString().' through '.$end->toDateString().').');
        $failed = false;
        for ($day = $end->copy()->startOfDay(); $day >= $start->copy()->startOfDay(); $day->subDay()) {
            if (!$explicitRange && $day->lt($end->copy()->subDay()->startOfDay()) && Cache::has('iws.sync_day.'.$day->toDateString())) {
                continue;
            }
            try {
                $count = $ledger->sync($day, $day);
                $this->info($day->toDateString().' - '.$count.' completed movement lines');
            } catch (\Throwable $exception) {
                $failed = true;
                $this->error($day->toDateString().' - sync failed: '.class_basename($exception));
                if ($exception instanceof \Illuminate\Http\Client\RequestException) {
                    $this->error('HTTP '.$exception->response->status());
                } elseif ($exception instanceof \Illuminate\Database\QueryException) {
                    $this->error('Database error '.$exception->getCode());
                }
            }
        }
        $summary = DB::table('iws_movements')
            ->whereBetween('occurred_at', [$end->copy()->startOfMonth(), $end->copy()->endOfDay()])
            ->selectRaw('plant, COUNT(*) AS rows_count, MAX(occurred_at) AS latest')
            ->groupBy('plant')->get()->keyBy('plant');
        foreach (['stamping', 'engine', 'shared'] as $plant) {
            $this->line(ucfirst($plant).': '.($summary->get($plant)->rows_count ?? 0).' month-to-date movement lines; latest '.($summary->get($plant)->latest ?? 'none'));
        }
        $this->info('IWS movement synchronization finished at '.now($timezone)->toDateTimeString().' WIB.');
        return $failed ? 1 : 0;
    }
}
