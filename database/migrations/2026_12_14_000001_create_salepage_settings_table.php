<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalepageSettingsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('salepage_settings')) {
            Schema::create('salepage_settings', function (Blueprint $t) {
                $t->string('key', 50)->primary();
                $t->string('value', 255)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('salepage_settings');
    }
}
