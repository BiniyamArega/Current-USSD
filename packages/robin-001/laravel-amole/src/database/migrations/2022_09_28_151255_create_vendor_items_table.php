<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVendorItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('vender_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vender_code')->references('id')->on('vendors');
            $table->integer('display_order');
            $table->string('name');
            $table->string('code');
            $table->string('monthly_price')->nullable();
            $table->string('yearly_price')->nullable();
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
        Schema::dropIfExists('vender_items');
    }
}
