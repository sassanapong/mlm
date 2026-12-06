<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalepageLinkVisitsTable extends Migration
{
    public function up()
    {
        Schema::create('salepage_link_visits', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('salepage_id');
            $t->string('ref_user_name', 200);          // สมาชิกเจ้าของลิงก์ (?ref=)
            $t->string('visitor_id', 40);              // คุกกี้สุ่ม ใช้นับ "จำนวนคน" (ไม่เก็บ IP)
            $t->string('channel', 20);                 // line, facebook, qr, direct ...
            $t->string('src', 40)->nullable();         // ค่า ?src= ที่ลิงก์แนบมา
            $t->string('referrer_host', 100)->nullable();
            $t->string('device', 10)->nullable();      // mobile / desktop
            $t->timestamp('created_at')->nullable();
            $t->index(['ref_user_name', 'created_at']);
            $t->index('salepage_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('salepage_link_visits');
    }
}
