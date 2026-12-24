<?php

namespace App\Console\Commands;

use App\Http\Controllers\BomController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncLedgerData extends Command
{
    protected $signature = 'ledger:sync {--skip-api : Recalculate legacy ledgers without requesting new Mile data}
        {--legacy-only : Run only the original Stamping ledger stages}';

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
        $failed = false;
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

            $failed = true;
        }

        // Existing production cron jobs may invoke ledger:sync directly. Include the
        // new movement and stock commands on that entry point, even if the legacy pull fails.
        // The Laravel scheduler explicitly selects --legacy-only and runs the IWS jobs separately.
        if (!$this->option('skip-api') && !$this->option('legacy-only')) {
            foreach (['iws:sync', 'iws:stock-sync'] as $command) {
                $this->line('Running '.$command.'...');
                try {
                    if ($this->call($command) !== 0) {
                        $failed = true;
                    }
                } catch (Throwable $exception) {
                    $failed = true;
                    Log::error('IWS synchronization command failed.', [
                        'command' => $command,
                        'exception_type' => get_class($exception),
                    ]);
                    $this->error($command.' failed: '.class_basename($exception));
                }
            }
        }

        $seconds = now()->diffInSeconds($startedAt);
        Log::info('Ledger synchronization finished.', [
            'steps' => array_keys($steps),
            'duration_seconds' => $seconds,
            'success' => !$failed,
        ]);
        if ($failed) {
            $this->error('Ledger synchronization finished with errors in '.$seconds.' seconds.');
            return 1;
        }

        $this->info('All requested ledger stages completed in '.$seconds.' seconds.');
        return 0;
    }
}
