<?php

namespace App\Console\Commands;

use App\Services\IwsStockSnapshot;
use Illuminate\Console\Command;

class SyncIwsStock extends Command
{
    protected $signature = 'iws:stock-sync {--location=* : Restrict to one or more warehouse codes}';
    protected $description = 'Refresh IWS goods and available stock for L303 and Engine process warehouses';

    public function handle(IwsStockSnapshot $stocks)
    {
        $locations = $stocks->locations();
        if ($this->option('location')) {
            $locations = $locations->whereIn('location', $this->option('location'));
        }
        $failed = false;
        foreach ($locations as $location) {
            try {
                $this->info($location->location.' - '.$stocks->syncLocation($location).' inventory records');
            } catch (\Throwable $exception) {
                $failed = true;
                $this->error($location->location.' - '.class_basename($exception));
                if ($exception instanceof \Illuminate\Http\Client\RequestException) {
                    $this->error('HTTP '.$exception->response->status());
                }
            }
        }
        return $failed ? 1 : 0;
    }
}
