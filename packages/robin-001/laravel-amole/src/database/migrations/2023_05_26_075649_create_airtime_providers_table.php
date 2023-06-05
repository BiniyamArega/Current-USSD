<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateAirtimeProvidersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('airtime_providers', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_name');
            $table->string('vendor_code');
            $table->string('vendor_account');
            $table->timestamps();
        });
        DB::table('airtime_providers')->insert([
            [
                'vendor_name'=>'Ethio Telecom',
                'vendor_code'=>'ETCAIRTIME',
                'vendor_account'=>'ETC'
            ],
            [
                'vendor_name'=>'Safaricom',
                'vendor_code'=>'SAFARICOMAIRTIME',
                'vendor_account'=>'SAFARICOM'
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('airtime_providers');
    }
}
