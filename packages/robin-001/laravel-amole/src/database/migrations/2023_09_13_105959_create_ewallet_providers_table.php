<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateEwalletProvidersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ewallet_providers', function (Blueprint $table) {
            $table->id();
            $table->string('display_order')->nullable();
            $table->string('service_provider');
            $table->string('provider_short_name');
            $table->string('vendor_code');
            $table->softDeletes();
            $table->timestamps();
        });
        
        DB::table('ewallet_providers')->insert([
            [
                'display_order'=>'1',
                'service_provider'=>'OroDigital Wallet',
                'provider_short_name'=>'OroDigital',
                'vendor_code'=>'OROODIG'
            ],
            [
                'display_order'=>'2',
                'service_provider'=>'Telebirr Wallet',
                'provider_short_name'=>'Telebirr',
                'vendor_code'=>'TELEBIRR'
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
        Schema::dropIfExists('ewallet_providers');
    }
}
