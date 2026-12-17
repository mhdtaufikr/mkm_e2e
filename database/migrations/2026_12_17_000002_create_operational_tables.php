<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOperationalTables extends Migration
{
    public function up()
    {
        // Adopt existing installations without recreating tables or changing their data.
        if (!Schema::hasTable('inventories')) {
            Schema::create('inventories', function (Blueprint $table) {
                $this->tableDefaults($table);
                $table->bigInteger('id', true);
                $table->string('id_api', 45);
                $table->date('date');
                $table->string('reference_no');
                $table->string('vendor_name');
                $table->integer('total_item');
                $table->string('type', 45);
                $table->string('status', 50);
                $table->string('no_po')->nullable();
                $table->string('location_code', 50);
                $table->string('location_name');
                $this->timestamps($table);
            });
        }

        if (!Schema::hasTable('inventory_items')) {
            Schema::create('inventory_items', function (Blueprint $table) {
                $this->tableDefaults($table);
                $table->bigInteger('id', true);
                $table->bigInteger('inventory_id');
                $table->string('code')->nullable();
                $table->string('part_no', 45)->nullable();
                $table->string('serial_name')->nullable();
                $table->decimal('expected_qty', 10, 2);
                $table->decimal('qty', 10, 2);
                $table->string('unit', 50);
                $table->string('status', 50);
                $table->string('serial_no')->nullable();
                $table->dateTime('delivery_date')->nullable();
                $this->timestamps($table);
                $table->index('inventory_id');
                $table->foreign('inventory_id')->references('id')->on('inventories')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('mst_boms')) {
            Schema::create('mst_boms', function (Blueprint $table) {
                $this->tableDefaults($table);
                $table->bigInteger('id', true);
                $table->string('dest')->nullable();
                $table->string('model')->nullable();
                $table->integer('bq')->nullable();
                $table->string('raw_material');
                $table->string('after_press');
                $table->string('after_welding');
                $table->string('finish_good', 45);
                $this->timestamps($table);
            });
        }

        if (!Schema::hasTable('mst_beginning_stocks')) {
            Schema::create('mst_beginning_stocks', function (Blueprint $table) {
                $this->tableDefaults($table);
                $table->bigInteger('id', true);
                $table->string('material_name');
                $table->decimal('qty', 10, 2)->default(0);
                $table->string('loc');
                $table->date('date');
                $this->timestamps($table);
            });
        }

        foreach (['l301_s', 'l302_s', 'l305_s', 'l310_s', 'l306_s'] as $name) {
            if (Schema::hasTable($name)) {
                continue;
            }
            Schema::create($name, function (Blueprint $table) use ($name) {
                $this->tableDefaults($table);
                $table->bigInteger('id', true);
                $table->string('material_name')->nullable($name !== 'l302_s');
                foreach (['beg', 'rcv', 'supply', 'sto'] as $column) {
                    $definition = $table->decimal($column, 10, 2);
                    if (in_array($name, ['l305_s', 'l310_s', 'l306_s'])) {
                        $definition->nullable();
                    } elseif (!($name === 'l302_s' && $column === 'supply')) {
                        $definition->default(0);
                    }
                }
                $table->date('date')->nullable(!in_array($name, ['l301_s', 'l302_s']));
                $this->timestamps($table);
            });
        }
    }

    private function tableDefaults(Blueprint $table): void
    {
        $table->engine = 'InnoDB';
        $table->charset = 'utf8mb4';
        $table->collation = 'utf8mb4_general_ci';
    }

    private function timestamps(Blueprint $table): void
    {
        $table->timestamp('created_at')->useCurrent();
        $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
    }

    public function down()
    {
        // Intentionally preserve operational tables and history, including adopted tables.
    }
}
