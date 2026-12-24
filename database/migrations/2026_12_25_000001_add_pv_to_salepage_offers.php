<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPvToSalepageOffers extends Migration
{
    public function up()
    {
        // PV ของเซต (ใช้คิดโบนัส) ว่าง = ใช้ PV ตามสินค้า
        if (!Schema::hasColumn('salepage_offers', 'pv')) {
            Schema::table('salepage_offers', function (Blueprint $t) {
                $t->unsignedInteger('pv')->nullable()->after('price');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('salepage_offers', 'pv')) {
            Schema::table('salepage_offers', function (Blueprint $t) {
                $t->dropColumn('pv');
            });
        }
    }
}
