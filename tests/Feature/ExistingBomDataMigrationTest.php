<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExistingBomDataMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration()
    {
        require_once database_path('migrations/2026_12_17_000005_seed_existing_stamping_bom_data.php');
        return new \SeedExistingStampingBomData;
    }

    public function test_fresh_migration_matches_all_58_existing_local_bom_relationships(): void
    {
        $rows = DB::table('mst_boms')->orderBy('id')
            ->get(['dest', 'model', 'bq', 'raw_material', 'after_press', 'after_welding', 'finish_good'])
            ->map(function ($row) { return (array) $row; })->all();
        $this->assertCount(58, $rows);
        // Fingerprint captured directly from the local reference database before exporting.
        $this->assertSame('5d12960f37ff3d71b3862694713b013b877dcc7319086cc685bbcc6033814e48', hash('sha256', json_encode($rows)));
        $this->assertSame(58, DB::table('flow_process_view')->count());
    }

    public function test_repeat_and_rollback_preserve_existing_quantities_blank_destinations_and_other_boms(): void
    {
        $row = DB::table('mst_boms')->where('raw_material', 'SLF1')->where('after_press', '5700B121')->first();
        DB::table('mst_boms')->where('id', $row->id)->update(['dest' => null, 'bq' => 99, 'updated_at' => '2026-12-01 12:00:00']);
        DB::table('mst_boms')->insert(['raw_material' => 'PRODUCTION-ONLY', 'after_press' => 'PROD-PRESS', 'after_welding' => 'PROD-WELD', 'finish_good' => 'PROD-FG', 'bq' => 7]);
        $before = DB::table('mst_boms')->orderBy('id')->get()->toJson();

        $this->migration()->up();
        $this->migration()->up();
        $this->migration()->down();

        $this->assertSame(59, DB::table('mst_boms')->count());
        $this->assertSame($before, DB::table('mst_boms')->orderBy('id')->get()->toJson());
    }
}
