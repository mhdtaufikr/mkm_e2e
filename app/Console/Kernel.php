<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('ledger:sync --legacy-only')
            ->cron(config('ledger.schedule', '*/30 * * * *'))
            ->timezone(config('ledger.timezone', 'Asia/Jakarta'))
            ->withoutOverlapping(180)
            ->appendOutputTo(storage_path('logs/ledger-sync.log'));

        $schedule->command('iws:sync')
            ->cron(config('ledger.schedule', '*/30 * * * *'))
            ->timezone(config('ledger.timezone', 'Asia/Jakarta'))
            ->withoutOverlapping(60)
            ->appendOutputTo(storage_path('logs/iws-ledger-sync.log'));

        $schedule->command('iws:stock-sync')
            ->cron(config('ledger.schedule', '*/30 * * * *'))
            ->timezone(config('ledger.timezone', 'Asia/Jakarta'))
            ->withoutOverlapping(90)
            ->appendOutputTo(storage_path('logs/iws-stock-sync.log'));
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
