<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| นำเข้า eWallet จากเอกเซล (เมนูกระเป๋าเงิน → นำเข้า eWallet)
|--------------------------------------------------------------------------
|
| ewallet_import_batches  1 แถว = 1 ไฟล์ที่อัปโหลด
|   status  draft = รอตรวจ/ยืนยัน / processing = กำลังจ่าย / completed = จ่ายครบ
|           partial = จ่ายแล้วบางส่วน (มีรายการล้มเหลว) / cancelled = ยกเลิกก่อนจ่าย
| ewallet_import_items    1 แถว = 1 แถวในไฟล์
|   check_status  ok / error (ห้ามยืนยัน) ตอนตรวจก่อนจ่าย
|   status        pending / success / failed ตอนจ่ายจริง
|
*/
class CreateEwalletImportTables extends Migration
{
    public function up()
    {
        Schema::create('ewallet_import_batches', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('file_name', 255);
            $table->string('file_path', 255);
            $table->char('file_hash', 64)->index();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);
            $table->unsignedInteger('warning_rows')->default(0);
            $table->unsignedInteger('paid_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->decimal('total_amount', 20, 2)->default(0);
            $table->decimal('paid_amount', 20, 2)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('created_by')->nullable();
            $table->string('created_by_name', 100)->nullable();
            $table->string('created_ip', 45)->nullable();
            $table->unsignedInteger('confirmed_by')->nullable();
            $table->string('confirmed_by_name', 100)->nullable();
            $table->string('confirmed_ip', 45)->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ewallet_import_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('batch_id')->index();
            $table->unsignedInteger('row_no');
            $table->string('user_name', 50)->nullable()->index();
            $table->string('raw_user_name', 100)->nullable();
            $table->string('file_member_name', 255)->nullable();
            $table->string('raw_amount', 100)->nullable();
            $table->decimal('amount', 20, 2)->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('customer_id')->nullable();
            $table->string('customer_name', 255)->nullable();
            $table->string('check_status', 10)->default('ok');
            $table->text('check_message')->nullable();
            $table->string('status', 10)->default('pending')->index();
            $table->unsignedBigInteger('ewallet_id')->nullable();
            $table->string('transaction_code', 50)->nullable();
            $table->decimal('old_balance', 20, 2)->nullable();
            $table->decimal('new_balance', 20, 2)->nullable();
            $table->text('error')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ewallet_import_items');
        Schema::dropIfExists('ewallet_import_batches');
    }
}
