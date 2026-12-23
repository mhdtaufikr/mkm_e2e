<?php

namespace App\Console\Commands;

use App\Services\IwsLedger;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncIwsLedger extends Command
{
    protected $signature = 'iws:sync {--start= : First date YYYY-MM-DD} {--end= : Last date YYYY-MM-DD}';
    protected $description = 'Synchronize every IWS warehouse order location for both plants';

    public function handle(IwsLedger $ledger)
    {
        $timezone = config('ledger.timezone', 'Asia/Jakarta');
        $end = $this->option('end') ? Carbon::parse($this->option('end'), $timezone) : now($timezone);
        $explicitRange = $this->option('start') !== null || $this->option('end') !== null;
        $start = $this->option('start') ? Carbon::parse($this->option('start'), $timezone)
            : $end->copy()->startOfMonth()->min($end->copy()->subDay()->startOfDay());
        if ($start->gt($end)) {
            $this->error('Start must be before end.');
            return 1;
        }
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
        return $failed ? 1 : 0;
    }
}
