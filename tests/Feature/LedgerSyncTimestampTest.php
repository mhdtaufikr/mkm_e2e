<?php

namespace Tests\Feature;

use App\Http\Controllers\BomController;
use App\Services\IwsLedger;
use App\Services\IwsStockSnapshot;
use App\Services\IwsMaterialFlow;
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

    public function test_stale_configuration_stops_iws_jobs_before_unauthenticated_api_requests(): void
    {
        config(['iws.api_key' => null, 'iws.engine' => null]);
        Http::fake();

        $this->artisan('iws:sync')->assertExitCode(1);
        $this->artisan('iws:stock-sync')->assertExitCode(1);
        try {
            app(BomController::class)->saveApiData();
            $this->fail('Legacy sync should fail before sending an unauthenticated request.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('configuration cache', $exception->getMessage());
        }
        Http::assertNothingSent();
    }

    public function test_legacy_cron_command_still_imports_engine_if_stamping_api_fails(): void
    {
        Carbon::setTestNow('2026-12-01 09:00:00');
        try {
            Http::fake(function ($request) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
                if (str_contains($request->url(), '/warehouse/inventory')) {
                    $records = ($query['location_id'] ?? '') === '652dd74278d3da5ab90e86f0'
                        ? [['_id'=>'stock-engine','location_id'=>$query['location_id'],'code'=>'ENGINE-STOCK','qty_goods'=>12]]
                        : [];
                    return Http::response(['collection'=>['data'=>$records,'last_page'=>1]]);
                }
                if (isset($query['location_id'])) {
                    return Http::response([], 503);
                }
                $orders = ($query['type'] ?? '') === 'inbound' && str_starts_with($query['start_date'] ?? '', '2026-12-01')
                    ? [[
                        '_id'=>'engine-import','location_id'=>'66ab280b65703d62790fb4e6',
                        'type'=>'inbound','status'=>'DONE','updated_at'=>'2026-12-01 08:00:00',
                        'item'=>[['code'=>'ENGINE-ORDER','qty'=>9,'status'=>'done','order_unit'=>'pcs']],
                    ]]
                    : [];
                return Http::response(['data'=>$orders,'last_page'=>1]);
            });

            // The command returns the legacy failure, but the independent Engine phases still finish.
            $this->artisan('ledger:sync')->assertExitCode(1);
            $this->assertDatabaseHas('iws_movements', ['plant'=>'engine','code'=>'ENGINE-ORDER','qty'=>9]);
            $this->assertDatabaseHas('iws_stock_snapshots', ['plant'=>'engine','location'=>'L402','code'=>'ENGINE-STOCK','goods_qty'=>12]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_stock_snapshot_uses_goods_quantity_and_inventory_location(): void
    {
        Http::fake(['*' => Http::response(['collection'=>[
            'data'=>[['_id'=>'stock-1','location_id'=>'5ff7c27b04524f00c07b48c2','code'=>'WIP-A','qty'=>999,'qty_goods'=>7,'qty_available'=>6]],
            'last_page'=>1,
        ]])]);
        $location = (object)['location_id'=>'5ff7c27b04524f00c07b48c2','location'=>'NOUBA L310','plant'=>'stamping'];
        app(IwsStockSnapshot::class)->syncLocation($location);
        $this->assertDatabaseHas('iws_stock_snapshots', ['location'=>'NOUBA L310','code'=>'WIP-A','goods_qty'=>7,'available_qty'=>6]);
        $this->assertDatabaseMissing('iws_stock_snapshots', ['code'=>'WIP-A','goods_qty'=>999]);
    }

    public function test_engine_supply_estimate_requires_unique_same_code_source(): void
    {
        $ledger = app(IwsLedger::class);
        $order = ['_id'=>'machining','location_id'=>'65237e8a2bb60d0b4a0d0ee0','type'=>'inbound',
            'status'=>'DONE','updated_at'=>now()->toDateTimeString(),'item'=>[['code'=>'SH-A','qty'=>12,'status'=>'done','order_unit'=>'pcs']]];
        $contact = array_replace($order,['_id'=>'contact','location_id'=>'66ab280b65703d62790fb4e6',
            'item'=>[['code'=>'SH-A','qty'=>8,'status'=>'done','order_unit'=>'pcs']]]);
        $ledger->importOrders([$order,$contact]);
        $service = app(IwsMaterialFlow::class);
        $source = $service->movements('engine')->firstWhere('location','SH');
        $this->assertEquals(0, $source['supply']);
        $this->assertEquals(8, $source['derived_supply']);
        $ledger->importOrders([array_replace($order,['_id'=>'hardening','location_id'=>'68e347e84cb00cf21704dc4c'])]);
        $source = $service->movements('engine')->firstWhere('location','SH');
        $this->assertArrayNotHasKey('derived_supply', $source);
    }

    public function test_iws_orders_classify_shared_products_and_replace_corrected_transactions(): void
    {
        $ledger = app(IwsLedger::class);
        $order = [
            '_id' => 'production', 'location_id' => '652dd74278d3da5ab90e86f0',
            'type' => 'outbound', 'status' => 'DONE', 'updated_at' => '2026-12-23 09:00:00',
            'custom_field' => ['plant' => 'ENGINE', 'destinationCode' => 'KRM'],
            'item' => [
                ['code' => 'PART-A', 'qty' => 10, 'status' => 'done', 'location_code' => 'TEMPFG'],
                ['code' => 'PART-B', 'qty' => 99, 'status' => 'ongoing'],
            ],
        ];
        $delivery = [
            '_id' => 'delivery', 'location_id' => '6582efb05ffa98822f0c0c0a',
            'type' => 'inbound', 'status' => 'DONE', 'updated_at' => '2026-12-23 10:00:00',
            'item' => [['code' => 'PART-A', 'qty' => 10, 'status' => 'Goods']],
        ];
        $ledger->importOrders([$order, $delivery]);
        $ledger->classifyShared();
        $this->assertDatabaseHas('iws_movements', [
            'order_id' => 'production', 'location' => 'L402', 'destination' => 'KRM',
            'transit_location' => 'TEMPFG', 'plant_source' => 'api', 'qty' => 10,
        ]);
        $this->assertDatabaseHas('iws_movements', ['order_id' => 'delivery', 'plant' => 'engine', 'plant_source' => 'product']);
        $this->assertDatabaseMissing('iws_movements', ['code' => 'PART-B']);

        $order['status'] = 'CANCEL';
        $ledger->importOrders([$order]);
        $ledger->classifyShared();
        $this->assertDatabaseMissing('iws_movements', ['order_id' => 'production']);
        $this->assertDatabaseHas('iws_movements', ['order_id' => 'delivery', 'plant' => 'shared']);
    }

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
