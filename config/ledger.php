<?php

return [
    'schedule' => env('LEDGER_SYNC_CRON', '5 7 * * *'),
    'schedule_label' => env('LEDGER_SYNC_LABEL', 'Daily at 07:05 WIB'),
    'timezone' => env('LEDGER_SYNC_TIMEZONE', 'Asia/Jakarta'),
];
