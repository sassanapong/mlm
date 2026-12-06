<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| SalePage (หน้าขายสำหรับแชร์ผ่านลิงก์ Affiliate / Line OA)
|--------------------------------------------------------------------------
|
| salepages            1 แถว = 1 หน้าขาย (slug ใช้เป็นลิงก์ /sp/{slug})
| salepage_blocks      บล็อกเนื้อหาของหน้า เรียงตาม sort (video/text/carousel/guarantee) เก็บข้อมูลเป็น JSON ใน data
| salepage_offers      เซตโปรโมชัน (ราคาเซต + ค่าส่งของเซต + รูปสินค้าของเซต) — ราคาปลีกไม่เก็บซ้ำ ดึงจาก products_cost.selling_price
| salepage_offer_items สินค้าในเซต (product_id x qty)
|
| db_orders (ตารางเดิม) เพิ่มคอลัมน์ให้ออเดอร์จาก SalePage:
|   order_source        member (เดิม) / salepage  — ใช้แยก Type ในหน้ารายการ
|   salepage_id, salepage_offer_id, ref_user_name (รหัสผู้แชร์), offer_snapshot (ราคา/ค่าส่ง/รายการ ณ ตอนซื้อ)
|   pay_type เพิ่มค่า transfer (โอน/แนบสลิป)
|
*/
class CreateSalepageTables extends Migration
{
    public function up()
    {
        Schema::create('salepages', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 150);
            $table->string('slug', 100)->unique();
            $table->string('status', 20)->default('draft'); // draft / active / inactive
            $table->string('cta_text', 50)->default('ดูโปรโมชัน');
            $table->string('og_title', 150)->nullable();
            $table->string('og_image', 255)->nullable();
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->dateTime('published_at')->nullable(); // เคยเผยแพร่แล้ว => แก้ slug ไม่ได้
            $table->unsignedInteger('visit_count')->default(0);
            $table->string('created_by', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        Schema::create('salepage_blocks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('salepage_id');
            $table->string('type', 20); // video / text / carousel / guarantee
            $table->unsignedSmallInteger('sort')->default(0);
            $table->longText('data')->nullable(); // JSON
            $table->timestamps();

            $table->index(['salepage_id', 'sort']);
            $table->foreign('salepage_id')->references('id')->on('salepages')->onDelete('cascade');
        });

        Schema::create('salepage_offers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('salepage_id');
            $table->string('name', 100);
            $table->string('badge', 30)->nullable();
            $table->string('image', 255)->nullable(); // รูปสินค้าของเซต (อัปโหลดใน /salepage)
            $table->decimal('price', 10, 2);            // ราคาเซต
            $table->string('ship_mode', 10)->default('flat'); // flat = เก็บค่าส่ง / free = ส่งฟรี
            $table->decimal('ship_fee', 10, 2)->default(0);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['salepage_id', 'sort']);
            $table->foreign('salepage_id')->references('id')->on('salepages')->onDelete('cascade');
        });

        Schema::create('salepage_offer_items', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('offer_id');
            $table->unsignedInteger('product_id');
            $table->unsignedInteger('qty')->default(1);
            $table->timestamps();

            $table->index('offer_id');
            $table->index('product_id');
            $table->foreign('offer_id')->references('id')->on('salepage_offers')->onDelete('cascade');
        });

        // db_orders เป็นตารางเดิม (MyISAM) — เพิ่มคอลัมน์แบบเช็คก่อน
        Schema::table('db_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('db_orders', 'order_source')) {
                $table->string('order_source', 20)->default('member')->index();
            }
            if (!Schema::hasColumn('db_orders', 'salepage_id')) {
                $table->unsignedInteger('salepage_id')->nullable()->index();
            }
            if (!Schema::hasColumn('db_orders', 'salepage_offer_id')) {
                $table->unsignedInteger('salepage_offer_id')->nullable();
            }
            if (!Schema::hasColumn('db_orders', 'ref_user_name')) {
                $table->string('ref_user_name', 100)->nullable()->index();
            }
            if (!Schema::hasColumn('db_orders', 'offer_snapshot')) {
                $table->text('offer_snapshot')->nullable();
            }
        });

        DB::statement("ALTER TABLE `db_orders` MODIFY `pay_type` ENUM('e-wallet','payso','transfer') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT 'e-wallet'");
    }

    public function down()
    {
        DB::statement("ALTER TABLE `db_orders` MODIFY `pay_type` ENUM('e-wallet','payso') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT 'e-wallet'");

        Schema::table('db_orders', function (Blueprint $table) {
            $table->dropColumn(['order_source', 'salepage_id', 'salepage_offer_id', 'ref_user_name', 'offer_snapshot']);
        });

        Schema::dropIfExists('salepage_offer_items');
        Schema::dropIfExists('salepage_offers');
        Schema::dropIfExists('salepage_blocks');
        Schema::dropIfExists('salepages');
    }
}
