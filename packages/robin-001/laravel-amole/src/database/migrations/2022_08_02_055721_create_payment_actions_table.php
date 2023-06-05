<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentActionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payment_actions', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->softDeletes();
            $table->timestamps();
        });

        \Illuminate\Support\Facades\DB::table('payment_actions')->insert([
            ['name'=>'SALE','code'=>''],
            ['name'=>'DEPOSIT','code'=>''],
            ['name'=>'REFUND','code'=>''],
            ['name'=>'WITHDRAWAL','code'=>''],
            ['name'=>'AUTHORIZATION','code'=>''],
            ['name'=>'AIRTIME_TOPUP','code'=>''],
            ['name'=>'BILL_LOOKUP','code'=>''],
            ['name'=>'BILL_PAYMENT','code'=>'']
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('payment_actions');
    }
}
