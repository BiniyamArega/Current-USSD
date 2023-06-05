<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('customer_id');
            $table->string('amount');
            $table->string('recipient')->nullable();
            $table->string('trans_id')->nullable();
            $table->string('description')->nullable();
            $table->string('reference_number')->nullable();
            $table->string('confirmation_number')->nullable();
            $table->string('status')->default('Pending');
            $table->string('short_message');
            $table->string('long_message');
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
        Schema::dropIfExists('transactions');
    }
}
