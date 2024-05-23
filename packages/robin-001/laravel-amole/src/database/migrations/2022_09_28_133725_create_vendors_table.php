<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateVendorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('display_order')->nullable();
            $table->string('service_provider')->nullable();
            $table->string('provider_short_name')->nullable();
            $table->string('vendor_code')->nullable();
            $table->string('service_call')->nullable();
            $table->timestamps();
        });
        DB::table('vendors')->insert([
            [
                'display_order'=>'',
                'service_provider'=>'DStv Ethiopia',
                'provider_short_name'=>'DStv',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::DSTV,
                'service_call'=>'DSTVBillLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'CANAL+ Ethiopia',
                'provider_short_name'=>'CANAL+',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::CANAL,
                'service_call'=>'CANALBillLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'ETHSwitch Bill Payments',
                'provider_short_name'=>'ETHSwitch Bills',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::ETHSWITCH,
                'service_call'=>'ETHSwitchLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'WebSprix Internet Services',
                'provider_short_name'=>'WebSprix',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::WEBSPRIX,
                'service_call'=>'WebSprixBillLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'WeBirr Bill Services',
                'provider_short_name'=>'WeBirr',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::WEBIRR,
                'service_call'=>'WeBirrBillLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'Uni-Cash School Fees',
                'provider_short_name'=>'Uni-Cash',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::UNICASH,
                'service_call'=>'UniCashBillLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'Derash (ERA-Taxes)',
                'provider_short_name'=>'Derash',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::DERASH,
                'service_call'=>'DerashBillLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'Guzo Go Bill Services',
                'provider_short_name'=>'Guzo Go',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::GUZOGO,
                'service_call'=>'GuzoGoPNRLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'Liyu Bus Tickets',
                'provider_short_name'=>'Liyu Bus',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::LIYUBUS,
                'service_call'=>'LiyuBusLookup',
            ],
            [
                'display_order'=>'',
                'service_provider'=>'Ethiopian Airlines',
                'provider_short_name'=>'ET Airlines',
                'vendor_code'=>\Robin001\LaravelAmole\Models\Vendor::ETAIRFLY,
                'service_call'=>'PNRETFlyGateLookup',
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
        Schema::dropIfExists('vendors');
    }
}
