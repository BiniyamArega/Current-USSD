<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUssdMessagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ussd_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->nullable()->references('id')->on('ussd_requests');
            $table->string('message')->nullable();
            $table->string('response')->nullable();
            $table->string('session_continue')->nullable();
            $table->string('processed_in')->nullable();
            $table->string('processed_out')->nullable();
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
        Schema::dropIfExists('ussd_messages');
    }
}
