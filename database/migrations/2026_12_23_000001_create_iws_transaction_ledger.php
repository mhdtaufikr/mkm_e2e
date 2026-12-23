<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIwsTransactionLedger extends Migration
{
    public function up()
    {
        Schema::create('iws_movements', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 64);
            $table->unsignedInteger('line_no');
            $table->dateTime('occurred_at');
            $table->string('reference')->nullable();
            $table->string('direction', 12);
            $table->string('location_id', 64);
            $table->string('location', 100);
            $table->string('origin', 100)->nullable();
            $table->string('destination', 100)->nullable();
            $table->string('transit_location', 100)->nullable();
            $table->string('plant', 12);
            $table->string('plant_source', 20);
            $table->string('code', 150);
            $table->string('part_no', 150)->nullable();
            $table->string('group_no', 150)->nullable();
            $table->string('serial', 191)->nullable();
            $table->string('product_name')->nullable();
            $table->string('process')->nullable();
            $table->string('product_model', 100)->nullable();
            $table->string('part_type', 100)->nullable();
            $table->string('api_bq', 50)->nullable();
            $table->decimal('qty', 18, 4);
            $table->string('unit', 30)->nullable();
            $table->text('task_id')->nullable();
            $table->string('sap_operation', 100)->nullable();
            $table->string('status', 30);
            $table->unique(['order_id', 'line_no']);
            $table->index(['plant', 'occurred_at']);
            $table->index(['code', 'plant_source']);
            $table->index('serial');
        });

        Schema::create('iws_bom_links', function (Blueprint $table) {
            $table->id();
            $table->string('plant', 12);
            $table->string('input_code', 150);
            $table->string('output_code', 150);
            $table->string('process', 100);
            $table->decimal('input_qty', 18, 4);
            $table->decimal('output_qty', 18, 4);
            $table->timestamps();
            $table->unique(['plant', 'input_code', 'output_code', 'process'], 'iws_bom_relationship_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('iws_bom_links');
        Schema::dropIfExists('iws_movements');
    }
}
