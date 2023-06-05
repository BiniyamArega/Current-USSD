<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUssdRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ussd_requests', function (Blueprint $table) {
            $table->id();
            $table->string('type');//incoming or outgoing
            $table->string('transaction_id')->unique();
            $table->string('msisdn');
            $table->string('ussd_code');
            $table->string('network');
            $table->string('level');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ussd_requests');
    }
}
