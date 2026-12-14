<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddShowPhoneLineUrlToSalepageAffiliates extends Migration
{
    public function up()
    {
        Schema::table('salepage_affiliates', function (Blueprint $t) {
            if (!Schema::hasColumn('salepage_affiliates', 'show_phone')) {
                $t->boolean('show_phone')->default(1)->after('phone'); // เปิด/ปิดการแสดงเบอร์โทรที่หน้าขาย
            }
            if (!Schema::hasColumn('salepage_affiliates', 'line_url')) {
                $t->string('line_url', 255)->nullable()->after('line_id'); // ลิงก์ LINE (line.me / lin.ee)
            }
        });
    }

    public function down()
    {
        Schema::table('salepage_affiliates', function (Blueprint $t) {
            $t->dropColumn(['show_phone', 'line_url']);
        });
    }
}
