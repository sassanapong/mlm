<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ระบบจัดการ Stock สินค้า (เพิ่มคอลัมน์/ตารางใหม่เท่านั้น ไม่แก้ข้อมูลเดิม)
 *
 * - matreials           = รายการสินค้าย่อย (SKU) ที่นับสต็อกจริง เช่น MDK001 กาแฟภีม 39in1 (ห่อ)
 * - product_materals    = สินค้าขาย 1 ชุด ประกอบด้วย SKU อะไร กี่ชิ้น (มีอยู่แล้ว)
 * - db_stocks           = ยอดคงเหลือของ SKU แยก lot / คลัง (มีอยู่แล้ว)
 * - stock_order_deductions = บันทึกว่าบิลไหนตัดสต็อกไปแล้ว (กันตัดซ้ำ + ใช้คืนสต็อกตอนยกเลิก)
 */
class AddStockManagement extends Migration
{
    public function up()
    {
        Schema::table('matreials', function (Blueprint $table) {
            if (!Schema::hasColumn('matreials', 'sku_code')) {
                $table->string('sku_code', 50)->nullable()->after('id')->index();
            }
            if (!Schema::hasColumn('matreials', 'barcode')) {
                $table->string('barcode', 100)->nullable()->after('materials_name');
            }
            if (!Schema::hasColumn('matreials', 'unit_name')) {
                $table->string('unit_name', 50)->nullable()->after('barcode');
            }
            if (!Schema::hasColumn('matreials', 'alert_qty')) {
                $table->integer('alert_qty')->default(0)->after('unit_name');
            }
        });

        if (!Schema::hasColumn('products', 'stock_auto_deduct')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('stock_auto_deduct')->default(false)->after('status');
            });
        }

        if (!Schema::hasTable('stock_order_deductions')) {
            Schema::create('stock_order_deductions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('order_id')->unique();
                $table->string('code_order', 100)->nullable()->index();
                $table->string('status', 20); // deducted | returned
                $table->text('detail')->nullable(); // JSON [{stock_id, materials_id, amt}]
                $table->timestamp('deducted_at')->nullable();
                $table->timestamp('returned_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->string('key', 100)->primary();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        // บิลเก่าก่อนเปิดใช้ระบบนี้จะไม่ถูกตัดสต็อกย้อนหลัง
        if (!DB::table('app_settings')->where('key', 'stock.order_cutoff_id')->exists()) {
            DB::table('app_settings')->insert([
                'key' => 'stock.order_cutoff_id',
                'value' => (string) (DB::table('db_orders')->max('id') ?? 0),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        // ตั้งใจไม่ drop เพื่อกันข้อมูลสต็อกหาย
    }
}
