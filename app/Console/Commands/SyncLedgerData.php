<?php

namespace App\Console\Commands;

use App\Http\Controllers\BomController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncLedgerData extends Command
{
    protected $signature = 'ledger:sync {--skip-api : Recalculate ledgers without requesting new Mile data}';

    protected $description = 'Fetch Mile warehouse data and calculate every ledger in process order';

    public function handle(BomController $controller)
    {
        $steps = [
            'Mile API' => 'saveApiData',
            'L301 Raw Material' => 'data',
            'L302 Production Press' => 'l302',
            'L305 After Press' => 'l305',
            'L310 Production Welding' => 'l310',
            'L306 Finished Good' => 'l306',
        ];

        if ($this->option('skip-api')) {
            unset($steps['Mile API']);
        }

        $startedAt = now();
        $this->info('Ledger synchronization started at '.$startedAt->format('Y-m-d H:i:s'));

        try {
            foreach ($steps as $label => $method) {
                $this->line('Running '.$label.'...');
                $response = $controller->{$method}();

                if (!method_exists($response, 'getStatusCode') || $response->getStatusCode() >= 400) {
                    throw new \RuntimeException($label.' returned an invalid response.');
                }

                $this->info($label.' completed.');
            }
        } catch (Throwable $exception) {
            Log::error('Ledger synchronization failed.', [
                'step' => $label ?? 'unknown',
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);
            $this->error('Stopped at '.($label ?? 'unknown').': '.$exception->getMessage());

            return 1;
        }

        $seconds = now()->diffInSeconds($startedAt);
        Log::info('Ledger synchronization completed.', [
            'steps' => array_keys($steps),
            'duration_seconds' => $seconds,
        ]);
        $this->info('All ledger stages completed in '.$seconds.' seconds.');

        return 0;
    }
}
