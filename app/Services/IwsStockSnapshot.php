<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class IwsStockSnapshot
{
    public function locations()
    {
        // Seed verified dedicated warehouses even on a brand-new production database.
        // The order import can then discover any additional locations independently.
        $stamping = ['L303', 'NOUBA L310', 'HW', 'L331', 'SL FRAME FACK B'];
        $engine = config('iws.engine', []);
        $configured = collect(config('iws.locations', []))
            ->filter(fn ($location) => in_array($location, $stamping, true) || in_array($location, $engine, true))
            ->map(fn ($location, $id) => (object) [
                'location_id' => $id,
                'location' => $location,
                'plant' => in_array($location, $stamping, true) ? 'stamping' : 'engine',
            ]);
        $observed = DB::table('iws_movements')->whereIn('plant', ['engine', 'stamping'])
            ->where(function ($query) use ($stamping, $engine) {
                $query->whereIn('location', $stamping)->orWhereIn('location', $engine);
            })
            ->select('location_id', 'location', 'plant')->distinct()->whereNotNull('location_id')->get()
            ->filter(fn ($row) => $row->location_id && (in_array($row->location, $stamping, true) ? $row->plant === 'stamping' : $row->plant === 'engine'));

        return $configured->values()->concat($observed)->unique('location_id')->sortBy('location')->values();
    }

    public function syncLocation($location): int
    {
        return Cache::lock('iws.stock.'.$location->location_id, 600)->block(5, function () use ($location) {
            $page = 1;
            $stocks = [];
            $seen = [];
            $fetchedAt = now(config('ledger.timezone', 'Asia/Jakarta'))->toDateTimeString();
            do {
                $payload = Http::withHeaders(['x-api-key' => config('iws.api_key')])->timeout(90)->retry(2, 1000)
                    ->get('https://api.mile.app/public/v1/warehouse/inventory', [
                        'location_id' => $location->location_id, 'limit' => 10, 'page' => $page,
                    ])->throw()->json();
                $collection = $payload['collection'] ?? [];
                if (!isset($collection['data'], $collection['last_page']) || !is_array($collection['data'])) {
                    throw new RuntimeException('Invalid inventory API response.');
                }
                foreach ($collection['data'] as $item) {
                    if (($item['location_id'] ?? '') !== $location->location_id || empty($item['code'])) {
                        throw new RuntimeException('Inventory response contains an unexpected location or missing product code.');
                    }
                    if (!empty($item['_id'])) {
                        if (isset($seen[$item['_id']])) {
                            continue;
                        }
                        $seen[$item['_id']] = true;
                    }
                    $code = $item['code'];
                    $goods = is_numeric($item['qty_goods'] ?? null) ? (float) $item['qty_goods'] : null;
                    $available = is_numeric($item['qty_available'] ?? null) ? (float) $item['qty_available'] : null;
                    // Multiple inventory records for the same code are aggregated, preserving unknowns.
                    if (!isset($stocks[$code])) {
                        $stocks[$code] = [
                            'location_id' => $location->location_id, 'location' => $location->location,
                            'plant' => $location->plant, 'code' => $code, 'goods_qty' => $goods,
                            'available_qty' => $available, 'calculated_at' => ($item['last_calculated'] ?? null) ?: null,
                            'fetched_at' => $fetchedAt,
                        ];
                    } else {
                        $prior = &$stocks[$code];
                        $prior['goods_qty'] = $prior['goods_qty'] === null || $goods === null ? null : $prior['goods_qty'] + $goods;
                        $prior['available_qty'] = $prior['available_qty'] === null || $available === null ? null : $prior['available_qty'] + $available;
                        $prior['calculated_at'] = min($prior['calculated_at'], $item['last_calculated'] ?? null);
                        unset($prior);
                    }
                }
                $lastPage = (int) $collection['last_page'];
                $page++;
                unset($payload, $collection);
            } while ($page <= $lastPage);
            DB::transaction(function () use ($location, $stocks) {
                DB::table('iws_stock_snapshots')->where('location_id', $location->location_id)->delete();
                foreach (array_chunk(array_values($stocks), 200) as $chunk) {
                    DB::table('iws_stock_snapshots')->insert($chunk);
                }
            });
            return count($stocks);
        });
    }
}
