<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| โปรอัพ STAR (ไม่ใช้ชื่อสินค้าขึ้นต้น $ แยกโปร)
|--------------------------------------------------------------------------
|
| products.promo_type  ชนิดโปร (ดู PositionService::PROMO_TYPES) ว่าง = สินค้าปกติ
| products.hold_days   จำนวนวันที่ถือสิทธิ์ได้หลังจ่ายเงินสำเร็จ (ใช้กับผู้ซื้อที่ถูกบังคับโฮ)
|
| promo_rights  1 แถว = 1 สิทธิ์ที่ซื้อเก็บไว้ (โฮ) เพื่อนำไปใช้ให้ลูกทีมที่หน้าแจง PV
|   status  held = ถืออยู่ / used = ใช้แล้ว / expired = หมดอายุ (ไม่คืนเงิน ต่ออายุไม่ได้)
|
*/
class AddPromoTypeAndCreatePromoRights extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('promo_type', 30)->nullable()->after('status');
            $table->unsignedInteger('hold_days')->nullable()->after('promo_type');
        });

        Schema::create('promo_rights', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('owner_user_name', 50);
            $table->unsignedInteger('product_id');
            $table->string('promo_type', 30);
            $table->string('source_code_order', 50);
            $table->string('status', 20)->default('held');
            $table->dateTime('expire_at');
            $table->string('used_for_user_name', 50)->nullable();
            $table->string('used_code_order', 50)->nullable();
            $table->dateTime('used_at')->nullable();
            $table->timestamps();

            $table->index(['owner_user_name', 'status']);
            $table->index('source_code_order');
            $table->index('expire_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('promo_rights');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['promo_type', 'hold_days']);
        });
    }
}
