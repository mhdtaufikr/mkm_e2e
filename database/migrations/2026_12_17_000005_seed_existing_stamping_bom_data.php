<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class SeedExistingStampingBomData extends Migration
{
    public function up()
    {
        // Snapshot of the 58 existing local Stamping BOM relationships on 2026-12-17.
        // Preserve original codes, BQ and blank destinations; IDs/timestamps are generated here.
        $rows = [
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDAF15LH', 'after_press' => 'MK549569', 'after_welding' => 'MK549565M', 'finish_good' => 'MK549565M'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDAF15RH', 'after_press' => 'MK549570M', 'after_welding' => 'MK549566M', 'finish_good' => 'MK549566M'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDAF21', 'after_press' => 'MK402005M', 'after_welding' => 'MK402005M', 'finish_good' => 'MK402005M'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDAF21', 'after_press' => 'MK402006M', 'after_welding' => 'MK402006M', 'finish_good' => 'MK402006M'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 4, 'raw_material' => 'TDC7', 'after_press' => 'MK545796M', 'after_welding' => 'MK545796M', 'finish_good' => 'MK545796M'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 4, 'raw_material' => 'TDC7', 'after_press' => 'MK545797M', 'after_welding' => 'MK545797M', 'finish_good' => 'MK545797M'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 16, 'raw_material' => 'TDF12', 'after_press' => 'MK403041', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 16, 'raw_material' => 'TDF12', 'after_press' => 'MK403041', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDAI7', 'after_press' => 'MK405164', 'after_welding' => 'MK405160', 'finish_good' => 'MK405160'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDAR2', 'after_press' => 'MK353616M', 'after_welding' => 'MK353616M', 'finish_good' => 'MK353616M'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDAF1', 'after_press' => 'MK402054', 'after_welding' => 'MK402054', 'finish_good' => 'MK402054'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDF1LH', 'after_press' => 'MK403008', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDF1RH', 'after_press' => 'MK403009', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDF2LH', 'after_press' => 'MK403016M', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDF2RH', 'after_press' => 'MK403017M', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDC1', 'after_press' => 'MK485706', 'after_welding' => 'MK548901X1', 'finish_good' => 'MK548901X1'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDBR1LH', 'after_press' => 'MK545812', 'after_welding' => 'MK545812X1YM', 'finish_good' => 'MK545812X1YM'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDBR1RH', 'after_press' => 'MK545813', 'after_welding' => 'MK545813X1YM', 'finish_good' => 'MK545813X1YM'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDBR15', 'after_press' => 'MK548745M', 'after_welding' => 'MK548745M', 'finish_good' => 'MK548745M'],
            ['dest' => 'Press C', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDAR1', 'after_press' => 'MK353739M', 'after_welding' => 'MK353739M', 'finish_good' => 'MK353739M'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDC5L/R', 'after_press' => 'MK402151', 'after_welding' => 'MK402151', 'finish_good' => 'MK402151'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDC5L/R', 'after_press' => 'MK402152', 'after_welding' => 'MK402152', 'finish_good' => 'MK402152'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDAF2', 'after_press' => 'MK402163', 'after_welding' => 'MK403683M', 'finish_good' => 'MK403683M'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDAF3', 'after_press' => 'MK403414', 'after_welding' => 'MK403683M', 'finish_good' => 'MK403683M'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDC10', 'after_press' => 'MK402043', 'after_welding' => 'MK548901X1', 'finish_good' => 'MK548901X1'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDC11', 'after_press' => 'MK549563Y', 'after_welding' => 'MK549561Y', 'finish_good' => 'MK549561Y'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDC2', 'after_press' => 'ML325635', 'after_welding' => 'MK548901X1', 'finish_good' => 'MK548901X1'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF5', 'after_press' => 'MK403020', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF5', 'after_press' => 'MK403021', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF3', 'after_press' => 'MK403042M', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF3', 'after_press' => 'MK403043M', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF4', 'after_press' => 'MK403028', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF4', 'after_press' => 'MK403029', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF6', 'after_press' => 'MK403032', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF6', 'after_press' => 'MK403033', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF7', 'after_press' => 'MK403036', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF7', 'after_press' => 'MK403037', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press A', 'model' => 'TD', 'bq' => 1, 'raw_material' => 'TDJ15', 'after_press' => 'MK548473M', 'after_welding' => 'MK548743M', 'finish_good' => 'MK548743M'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDAF17', 'after_press' => 'MK402113', 'after_welding' => 'MK549565M', 'finish_good' => 'MK549565M'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDAF17', 'after_press' => 'MK402114', 'after_welding' => 'MK549582M', 'finish_good' => 'MK549582M'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDBR2', 'after_press' => 'MK548675Y', 'after_welding' => 'MK545812X1YM', 'finish_good' => 'MK545812X1YM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDBR2', 'after_press' => 'MK548676Y', 'after_welding' => 'MK545813X1YM', 'finish_good' => 'MK545813X1YM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF8', 'after_press' => 'MK403038M', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF8', 'after_press' => 'MK403039M', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF9', 'after_press' => 'MK403026', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF9', 'after_press' => 'MK403027', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF11', 'after_press' => 'MK435231', 'after_welding' => 'M50B31GJ6701XM', 'finish_good' => 'M50B31GJ6701XM'],
            ['dest' => 'Press F', 'model' => 'TD', 'bq' => 2, 'raw_material' => 'TDF11', 'after_press' => 'MK435232', 'after_welding' => 'M50B31GJ6702XM', 'finish_good' => 'M50B31GJ6702XM'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF1', 'after_press' => '5700B121', 'after_welding' => '5700C235', 'finish_good' => '5700C235'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF1', 'after_press' => '5700B122', 'after_welding' => '5700C236', 'finish_good' => '5700C236'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF4', 'after_press' => '5700B123', 'after_welding' => '5700C235', 'finish_good' => '5700C235'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF4', 'after_press' => '5700B124', 'after_welding' => '5700C236', 'finish_good' => '5700C236'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF2', 'after_press' => 'MB134151', 'after_welding' => '5700C235', 'finish_good' => '5700C235'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF2', 'after_press' => 'MB134080', 'after_welding' => '5700C236', 'finish_good' => '5700C236'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF11', 'after_press' => 'MB142819', 'after_welding' => '5700C235', 'finish_good' => '5700C235'],
            ['dest' => '', 'model' => 'SL', 'bq' => 2, 'raw_material' => 'SLF11', 'after_press' => 'MB142820', 'after_welding' => '5700C236', 'finish_good' => '5700C236'],
            ['dest' => '', 'model' => 'SL', 'bq' => 28, 'raw_material' => 'SLF9', 'after_press' => 'MB134087', 'after_welding' => '5700C235', 'finish_good' => '5700C235'],
            ['dest' => '', 'model' => 'SL', 'bq' => 28, 'raw_material' => 'SLF9', 'after_press' => 'MB134088', 'after_welding' => '5700C236', 'finish_good' => '5700C236'],
        ];

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                // BQ may have been edited in production. Keep that saved quantity unchanged.
                $identity = $row;
                unset($identity['bq']);
                $existing = DB::table('mst_boms');
                foreach ($identity as $field => $value) {
                    if (in_array($field, ['dest', 'model']) && ($value === '' || $value === null)) {
                        $existing->where(function ($query) use ($field) {
                            $query->whereNull($field)->orWhere($field, '');
                        });
                    } else {
                        $existing->where($field, $value);
                    }
                }
                if (!$existing->exists()) {
                    DB::table('mst_boms')->insert(array_merge($row, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }
        });
    }

    public function down()
    {
        // Preserve BOM master data on rollback, including rows already used by operations.
    }
}
