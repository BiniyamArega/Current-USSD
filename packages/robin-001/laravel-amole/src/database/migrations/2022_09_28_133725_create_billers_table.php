<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateBillersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('billers', function (Blueprint $table) {
            $table->id();
            $table->string('type')->nullable();
            $table->string('display_order')->nullable();
            $table->string('service_provider')->nullable();
            $table->string('biller_id')->nullable();
            $table->string('label1')->nullable();
            $table->string('label2')->nullable();
            $table->string('allow_partial')->nullable();
            $table->string('fee_amount')->nullable();
            $table->string('fee_percentage')->nullable();
            $table->string('active')->default('Y')->nullable();
            $table->timestamps();
        });
        DB::table('billers')->insert([
            [
                'type'=>'O',
                'service_provider'=>\Robin001\LaravelAmole\Models\Biller::DSTV,
                'biller_id'=>\Robin001\LaravelAmole\Models\Biller::DSTV,
                'label1'=>'Account Number',
                'label2'=>'Product',
                'allow_partial'=>'Y',
                'fee_amount'=>0,
                'fee_percentage'=>0,
                'active'=>'Y'
            ],
            [
                'type'=>'O',
                'service_provider'=>'CANAL+',
                'biller_id'=>\Robin001\LaravelAmole\Models\Biller::CANAL,
                'label1'=>'Account Number',
                'label2'=>'Product',
                'allow_partial'=>'Y',
                'fee_amount'=>0,
                'fee_percentage'=>0,
                'active'=>'Y'
            ],
            [
                'type'=>'O',
                'service_provider'=>'Ethiopian Airlines',
                'biller_id'=>\Robin001\LaravelAmole\Models\Biller::ETAIR,
                'label1'=>'Account Number',
                'label2'=>'Product',
                'allow_partial'=>'Y',
                'fee_amount'=>0,
                'fee_percentage'=>0,
                'active'=>'Y'
            ],
            [
                'type'=>'O',
                'service_provider'=>'WebSprix',
                'biller_id'=>\Robin001\LaravelAmole\Models\Biller::WEBSPRIX,
                'label1'=>'Account Number',
                'label2'=>'Product',
                'allow_partial'=>'Y',
                'fee_amount'=>0,
                'fee_percentage'=>0,
                'active'=>'Y'
            ],
            [
                'type'=>'O',
                'service_provider'=>\Robin001\LaravelAmole\Models\Biller::BSP,
                'biller_id'=>\Robin001\LaravelAmole\Models\Biller::BSP,
                'label1'=>'Account Number',
                'label2'=>'Product',
                'allow_partial'=>'Y',
                'fee_amount'=>0,
                'fee_percentage'=>0,
                'active'=>'Y'
            ],
            [
                'type'=>'O',
                'service_provider'=>\Robin001\LaravelAmole\Models\Biller::TRAFFIC,
                'biller_id'=>\Robin001\LaravelAmole\Models\Biller::TRAFFIC,
                'label1'=>'Account Number',
                'label2'=>'Product',
                'allow_partial'=>'Y',
                'fee_amount'=>0,
                'fee_percentage'=>0,
                'active'=>'Y'
            ],
            [
                'type'=>'O',
                'service_provider'=>\Robin001\LaravelAmole\Models\Biller::CONTENT,
                'biller_id'=>\Robin001\LaravelAmole\Models\Biller::CONTENT,
                'label1'=>'Account Number',
                'label2'=>'Product',
                'allow_partial'=>'Y',
                'fee_amount'=>0,
                'fee_percentage'=>0,
                'active'=>'Y'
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
        Schema::dropIfExists('billers');
    }
}
