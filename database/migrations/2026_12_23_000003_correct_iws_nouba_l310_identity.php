<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CorrectIwsNoubaL310Identity extends Migration
{
    public function up()
    {
        // Inventory API confirms this exact warehouse ID is NOUBA L310.
        $id = '5ff7c27b04524f00c07b48c2';
        DB::table('iws_movements')->where('location_id', $id)->where('location', 'L310')
            ->where('direction', 'inbound')->where('destination', 'L310')
            ->update(['destination'=>'NOUBA L310']);
        DB::table('iws_movements')->where('location_id', $id)->where('location', 'L310')
            ->where('direction', 'outbound')->where('origin', 'L310')
            ->update(['origin'=>'NOUBA L310']);
        DB::table('iws_movements')->where('location_id', $id)->where('location', 'L310')
            ->update(['location'=>'NOUBA L310']);
    }

    public function down()
    {
        // Keep the API-verified location identity and original five-location ledger untouched.
    }
}
