<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateContentCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('content_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category_id')->unique();
            $table->string('location')->nullable();
            $table->dateTime('event_begin')->default(\Carbon\Carbon::now());
            $table->dateTime('event_end')->default(\Carbon\Carbon::now());
            $table->foreignId('content_type_id')->references('id')->on('content_types');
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
        Schema::dropIfExists('content_categories');
    }
}
