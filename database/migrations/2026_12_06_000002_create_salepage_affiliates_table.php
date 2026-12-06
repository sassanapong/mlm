<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalepageAffiliatesTable extends Migration
{
    public function up()
    {
        Schema::create('salepage_affiliates', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('user_name', 200)->unique();      // รหัสสมาชิก (customers.user_name) = ค่า ?ref=
            $t->string('display_name', 100)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('line_id', 60)->nullable();
            $t->string('note', 150)->nullable();         // เช่น "ติดต่อรับราคาพิเศษ"
            $t->boolean('is_active')->default(1);
            $t->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('salepage_affiliates');
    }
}
