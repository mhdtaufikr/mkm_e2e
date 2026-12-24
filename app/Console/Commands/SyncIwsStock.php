<?php

namespace App\Console\Commands;

use App\Services\IwsStockSnapshot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SyncIwsStock extends Command
{
    protected $signature = 'iws:stock-sync {--location=* : Restrict to one or more warehouse codes}';
    protected $description = 'Refresh IWS goods and available stock for L303 and Engine process warehouses';

    public function handle(IwsStockSnapshot $stocks)
    {
        if (!Schema::hasTable('iws_movements') || !Schema::hasTable('iws_stock_snapshots')) {
            $this->error('IWS movement or stock table is missing. Apply the production migrations first.');
            return 1;
        }
        if (!filled(config('iws.api_key'))) {
            $this->error('IWS API key is missing. Check MILE_API_KEY and the application configuration cache.');
            return 1;
        }
        if (empty(config('iws.locations')) || empty(config('iws.engine'))) {
            $this->error('IWS location configuration is missing. Refresh the Laravel configuration cache.');
            return 1;
        }

        $locations = $stocks->locations();
        if ($this->option('location')) {
            $locations = $locations->whereIn('location', $this->option('location'));
        }
        if ($locations->isEmpty()) {
            $this->error('No eligible IWS stock locations matched the request.');
            return 1;
        }
        $this->info('IWS stock synchronization started at '.now(config('ledger.timezone'))->toDateTimeString().' WIB for '.$locations->count().' locations.');
        $failed = false;
        foreach ($locations as $location) {
            try {
                $this->line('Fetching '.$location->plant.' / '.$location->location.'...');
                $this->info($location->location.' - '.$stocks->syncLocation($location).' inventory records');
            } catch (\Throwable $exception) {
                $failed = true;
                $this->error($location->location.' - '.class_basename($exception));
                if ($exception instanceof \Illuminate\Http\Client\RequestException) {
                    $this->error('HTTP '.$exception->response->status());
                }
            }
        }
        $this->info('IWS stock synchronization finished at '.now(config('ledger.timezone'))->toDateTimeString().' WIB.');
        return $failed ? 1 : 0;
    }
}
