<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SO ขายเป็นสินค้า (set จากเมนู Product) แทนวัตถุดิบ/SKU
 * - sales_order_items.product_id: set ที่ขาย (บรรทัดเก่าแบบ SKU = null, ใช้ materials_id เหมือนเดิม)
 *   บรรทัดแบบ set เก็บ materials_id = 0 (คอลัมน์เดิมเป็น NOT NULL และไม่มี doctrine/dbal ให้แก้)
 * - sales_order_items.components: JSON ส่วนประกอบของ set ณ วันบันทึก [{materials_id, qty (ต่อ 1 set), sku_code, name, unit_name}]
 * - sales_order_delivery_items.set_qty: จำนวน set ที่ส่งในบรรทัดนี้ (หนึ่งแถวต่อ SKU ส่วนประกอบ; บรรทัดเก่า = null)
 */
class AddProductsToSalesOrderItems extends Migration
{
    public function up()
    {
        Schema::table('sales_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_order_items', 'product_id')) {
                $table->integer('product_id')->nullable()->index()->after('sales_order_id');
            }
            if (!Schema::hasColumn('sales_order_items', 'components')) {
                $table->text('components')->nullable()->after('unit_name');
            }
        });
        Schema::table('sales_order_delivery_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_order_delivery_items', 'set_qty')) {
                $table->integer('set_qty')->nullable()->after('qty');
            }
        });
    }

    public function down()
    {
        Schema::table('sales_order_delivery_items', function (Blueprint $table) {
            $table->dropColumn('set_qty');
        });
        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
            $table->dropColumn(['product_id', 'components']);
        });
    }
}
