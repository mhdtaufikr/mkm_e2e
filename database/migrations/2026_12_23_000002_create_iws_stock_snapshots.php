<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIwsStockSnapshots extends Migration
{
    public function up()
    {
        Schema::create('iws_stock_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('location_id', 64);
            $table->string('location', 100);
            $table->string('plant', 12);
            $table->string('code', 150);
            $table->decimal('goods_qty', 18, 4)->nullable();
            $table->decimal('available_qty', 18, 4)->nullable();
            $table->dateTime('calculated_at')->nullable();
            $table->dateTime('fetched_at');
            $table->unique(['location_id', 'code']);
            $table->index(['plant', 'location']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('iws_stock_snapshots');
    }
}
