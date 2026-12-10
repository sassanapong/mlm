<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| นำเข้า eWallet หักภาษี 3% จากยอดในไฟล์
|   items.amount = ยอดในไฟล์ (ก่อนหัก) / tax_amount = ภาษี 3% / net_amount = ยอดสุทธิที่เข้า eWallet
|   batches.total_amount = ยอดไฟล์รวม / total_tax / total_net ; paid_amount = ยอดสุทธิที่จ่ายแล้ว
*/
class AddTaxToEwalletImportTables extends Migration
{
    public function up()
    {
        Schema::table('ewallet_import_items', function (Blueprint $table) {
            $table->decimal('tax_amount', 20, 2)->nullable()->after('amount');
            $table->decimal('net_amount', 20, 2)->nullable()->after('tax_amount');
        });
        Schema::table('ewallet_import_batches', function (Blueprint $table) {
            $table->decimal('total_tax', 20, 2)->default(0)->after('total_amount');
            $table->decimal('total_net', 20, 2)->default(0)->after('total_tax');
        });
    }

    public function down()
    {
        Schema::table('ewallet_import_items', function (Blueprint $table) {
            $table->dropColumn(['tax_amount', 'net_amount']);
        });
        Schema::table('ewallet_import_batches', function (Blueprint $table) {
            $table->dropColumn(['total_tax', 'total_net']);
        });
    }
}
