<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLanguagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->timestamps();
        });

        \Illuminate\Support\Facades\DB::table('languages')->insert(
            [
                ['name'=>'Ahmaric','code'=>'am'],
                ['name'=>'Oromiifa','code'=>'or'],
                ['name'=>'Tigrinya','code'=>'tg'],
                ['name'=>'English','code'=>'en']
            ]
        );

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('languages');
    }
}
