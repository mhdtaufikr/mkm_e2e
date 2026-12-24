<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IwsLedger
{
    public function sync(Carbon $start, Carbon $end): int
    {
        return Cache::lock('iws.ledger.sync', 3600)->block(5, function () use ($start, $end) {
            $orders = [];
            // Separate directions also avoids the API's intermittent combined-order 500 response.
            foreach (['inbound', 'outbound'] as $direction) {
                $page = 1;
                do {
                    $response = Http::withHeaders(['x-api-key' => config('iws.api_key')])
                        ->timeout(90)->retry(2, 1000)
                        ->get('https://api.mile.app/public/v1/warehouse/order', [
                            'limit' => 50, 'page' => $page, 'type' => $direction,
                            'start_date' => $start->copy()->startOfDay()->format('Y-m-d H:i:s'),
                            'end_date' => $end->copy()->endOfDay()->format('Y-m-d H:i:s'),
                        ])->throw()->json();

                    if (!isset($response['data'], $response['last_page']) || !is_array($response['data'])) {
                        throw new RuntimeException('Invalid IWS order response.');
                    }
                    foreach ($response['data'] as $order) {
                        if (empty($order['_id'])) {
                            throw new RuntimeException('IWS order has no identifier.');
                        }
                        $orders[$order['_id']] = $this->movementRows($order);
                    }
                    $page++;
                } while ($page <= (int) $response['last_page']);
            }

            $count = $this->saveRows($orders);
            $this->classifyShared();
            Cache::forever('iws.last_sync_at', now()->toIso8601String());
            Cache::forever('iws.sync_day.'.$start->toDateString(), now()->toIso8601String());
            return $count;
        });
    }

    public function importOrders(array $orders): int
    {
        $normalized = [];
        foreach ($orders as $order) {
            if (empty($order['_id'])) {
                throw new RuntimeException('IWS order has no identifier.');
            }
            $normalized[$order['_id']] = $this->movementRows($order);
        }
        return $this->saveRows($normalized);
    }

    private function saveRows(array $orders): int
    {
        $count = 0;
        DB::transaction(function () use ($orders, &$count) {
            foreach ($orders as $orderId => $rows) {
                // Replace the order as a unit so corrections and cancellations are reflected.
                DB::table('iws_movements')->where('order_id', $orderId)->delete();
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table('iws_movements')->insert($chunk);
                }
                $count += count($rows);
            }
        });

        return $count;
    }

    private function movementRows(array $order): array
    {
        if (strtoupper($order['status'] ?? '') !== 'DONE' ||
            !in_array($order['type'] ?? '', ['inbound', 'outbound'], true)) {
            return [];
        }

        $rows = [];
        $direction = $order['type'];
        $orderLocationId = $order['location_id'] ?? '';
        $custom = $order['custom_field'] ?? [];
        $units = array_column($order['raw_item'] ?? [], 'unit', 'code');
        foreach (($order['item'] ?? []) as $line => $item) {
            $status = strtoupper($item['status'] ?? '');
            if (!in_array($status, ['DONE', 'GOOD', 'GOODS'], true) || empty($item['code']) || !is_numeric($item['qty'] ?? null)) {
                continue;
            }
            $product = $item['product'] ?? [];
            $fields = array_merge($product['custom_field'] ?? [], $item['custom_field_product'] ?? []);
            $itemLocation = $this->location($item['location_id'] ?? '', $item['location_code'] ?? null);
            $location = $this->location($orderLocationId, $direction === 'inbound' ? ($item['location_code'] ?? null) : null);
            $origin = $direction === 'outbound'
                ? $this->location($custom['originLocationId'] ?? $item['location_id_source'] ?? $orderLocationId)
                : (isset($custom['originLocationId']) || isset($item['location_id_source'])
                    ? $this->location($custom['originLocationId'] ?? $item['location_id_source']) : null);
            $destination = $direction === 'inbound' ? $location : (
                isset($custom['destinationLocationId']) || !empty($custom['destinationCode'])
                    ? $this->location($custom['destinationLocationId'] ?? '', $custom['destinationCode'] ?? null)
                    : $itemLocation
            );

            if ($direction === 'outbound' && $destination === $location) {
                $destination = null;
            }
            $explicitPlant = strtolower(trim($custom['plant'] ?? $order['plant'] ?? ''));
            $plant = in_array($explicitPlant, ['stamping', 'engine'], true) ? $explicitPlant : $this->locationPlant($location);
            $source = in_array($explicitPlant, ['stamping', 'engine'], true) ? 'api' : ($plant === 'shared' ? 'unclassified' : 'location');
            if ($plant === 'shared' && $origin !== null && $this->locationPlant($origin) !== 'shared') {
                $plant = $this->locationPlant($origin);
                $source = 'origin';
            }

            $rows[] = [
                'order_id' => $order['_id'], 'line_no' => $line,
                'occurred_at' => Carbon::parse($order['updated_at'] ?? $order['created_at'])->format('Y-m-d H:i:s'),
                'reference' => $order['refNumber'] ?? null,
                'direction' => $direction, 'location_id' => $orderLocationId, 'location' => $location,
                'origin' => $origin, 'destination' => $destination,
                'transit_location' => $direction === 'outbound' && $itemLocation !== $location && $itemLocation !== $destination ? $itemLocation : null,
                'plant' => $plant, 'plant_source' => $source,
                'code' => $item['code'], 'part_no' => $item['part_no'] ?? $fields['part_no'] ?? null,
                'group_no' => $item['group_no'] ?? $fields['group_no'] ?? null,
                'serial' => $item['serial_number'] ?? null,
                'product_name' => $item['product_name'] ?? $product['name'] ?? null,
                'process' => $custom['weldingcode'] ?? $fields['prod_process'] ?? null,
                'product_model' => $fields['model'] ?? null,
                'part_type' => $fields['part_type'] ?? null,
                'api_bq' => isset($fields['BQ']) && is_scalar($fields['BQ']) ? (string) $fields['BQ'] : null,
                'qty' => $item['qty'], 'unit' => ($item['order_unit'] ?? null) ?: (($product['default_unit'] ?? null) ?: ($units[$item['code']] ?? null)),
                'task_id' => $custom['taskId'] ?? null, 'sap_operation' => $custom['sap_operation_type'] ?? null,
                'status' => $status,
            ];
        }

        return $rows;
    }

    private function location(string $id, ?string $code = null): string
    {
        return config('iws.locations')[$id] ?? (strtoupper(trim($code ?? '')) ?: ($id ?: 'UNKNOWN'));
    }

    private function locationPlant(string $location): string
    {
        foreach (['stamping', 'engine'] as $plant) {
            if (in_array($location, config('iws.'.$plant), true)) {
                return $plant;
            }
        }
        return 'shared';
    }

    public function classifyShared(): void
    {
        DB::transaction(function () {
            $locations = config('iws.locations');
            $headers = DB::table('iws_movements')->whereIn('location_id', array_keys($locations))
                ->select('location_id', 'location')->distinct()->get();
            foreach ($headers as $header) {
                $canonical = $locations[$header->location_id];
                if ($header->location === $canonical) {
                    continue;
                }
                $matches = DB::table('iws_movements')->where('location_id', $header->location_id)
                    ->where('location', $header->location);
                (clone $matches)->where('direction', 'inbound')->where('destination', $header->location)
                    ->update(['destination' => $canonical]);
                $matches->update(['location' => $canonical]);
            }
            foreach (['location', 'origin', 'destination', 'transit_location'] as $column) {
                $unresolvedIds = DB::table('iws_movements')->whereIn($column, array_keys($locations))->distinct()->pluck($column);
                foreach ($unresolvedIds as $id) {
                    DB::table('iws_movements')->where($column, $id)->update([$column => $locations[$id]]);
                }
            }
            foreach (['stamping', 'engine'] as $plant) {
                DB::table('iws_movements')->where('plant_source', '<>', 'api')
                    ->whereIn('location', config('iws.'.$plant))
                    ->where(fn ($query) => $query->where('plant', '<>', $plant)->orWhere('plant_source', '<>', 'location'))
                    ->update(['plant' => $plant, 'plant_source' => 'location']);
                DB::table('iws_movements')->whereIn('plant_source', ['unclassified', 'product', 'serial'])
                    ->whereIn('origin', config('iws.'.$plant))->update(['plant' => $plant, 'plant_source' => 'origin']);
            }
            $authoritative = ['api', 'location', 'origin'];
            DB::table('iws_movements')->whereIn('plant_source', ['unclassified', 'product', 'serial'])
                ->update(['plant' => 'shared', 'plant_source' => 'unclassified']);

            $serialMatches = DB::table('iws_movements as shared')
                ->join('iws_movements as evidence', function ($join) {
                    $join->on('shared.serial', '=', 'evidence.serial')->on('shared.code', '=', 'evidence.code');
                })
                ->where('shared.plant_source', 'unclassified')->whereNotNull('shared.serial')->where('shared.serial', '<>', '')
                ->whereIn('evidence.plant_source', $authoritative)
                ->groupBy('shared.id')->selectRaw('shared.id, MIN(evidence.plant) as plant')
                ->havingRaw('COUNT(DISTINCT evidence.plant) = 1')->pluck('plant', 'id');
            foreach ($serialMatches->groupBy(fn ($plant) => $plant, true) as $plant => $matches) {
                foreach ($matches->keys()->chunk(300) as $chunk) {
                    DB::table('iws_movements')->whereIn('id', $chunk)->update(['plant' => $plant, 'plant_source' => 'serial']);
                }
            }

            // Only authoritative plant evidence participates in exact product-code inference.
            $known = DB::table('iws_movements')->whereIn('plant_source', $authoritative)
                ->groupBy('code')->selectRaw('code, MIN(plant) as plant')
                ->havingRaw('COUNT(DISTINCT plant) = 1')->pluck('plant', 'code');
            foreach ($known->groupBy(fn ($plant) => $plant, true) as $plant => $codes) {
                foreach ($codes->keys()->chunk(300) as $chunk) {
                    DB::table('iws_movements')->where('plant_source', 'unclassified')
                        ->whereIn('code', $chunk)->update(['plant' => $plant, 'plant_source' => 'product']);
                }
            }
        });
    }
}
