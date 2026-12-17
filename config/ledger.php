<?php

return [
    'schedule' => env('LEDGER_SYNC_CRON', '*/30 * * * *'),
    'schedule_label' => env('LEDGER_SYNC_LABEL', 'Setiap 30 menit (WIB)'),
    'timezone' => env('LEDGER_SYNC_TIMEZONE', 'Asia/Jakarta'),
];
