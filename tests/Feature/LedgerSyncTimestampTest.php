<?php

namespace Tests\Feature;

use App\Http\Controllers\BomController;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LedgerSyncTimestampTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_pulls_update_timestamp_even_without_new_transactions(): void
    {
        Http::fake(['*' => Http::response(['data' => []])]);
        Cache::forget('ledger.last_api_sync_at');
        try {
            Carbon::setTestNow('2026-12-17 01:00:00');
            app(BomController::class)->saveApiData();
            $first = Cache::get('ledger.last_api_sync_at');

            Carbon::setTestNow('2026-12-17 01:30:00');
            app(BomController::class)->saveApiData();
            $this->assertNotSame($first, Cache::get('ledger.last_api_sync_at'));
            $this->assertTrue(Carbon::parse(Cache::get('ledger.last_api_sync_at'))->equalTo(now()));
            $this->assertSame(0, DB::table('inventories')->count());
            Http::assertSentCount(12);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_failed_pull_preserves_the_last_successful_sync_timestamp(): void
    {
        $previous = '2026-12-17T01:00:00+00:00';
        Cache::forever('ledger.last_api_sync_at', $previous);
        Http::fake(['*' => Http::response([], 503)]);
        try {
            app(BomController::class)->saveApiData();
            $this->fail('A failed API pull should not be reported as successful.');
        } catch (RequestException $exception) {
            $this->assertSame(503, $exception->response->status());
        }
        $this->assertSame($previous, Cache::get('ledger.last_api_sync_at'));
    }
}
