<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ใบสั่งขายส่ง (SO) + ใบส่งของ (DO) — สร้างตารางใหม่เท่านั้น
 * สถานะ SO: draft → pending → approved → partial → delivered → closed  (cancelled)
 */
class CreateSalesOrders extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('sales_orders')) {
            Schema::create('sales_orders', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->string('so_no', 30)->unique();
                $table->string('status', 20)->default('draft')->index();
                $table->date('order_date')->index();
                $table->date('delivery_date')->nullable();

                // ลูกค้า (บันทึกในใบ ไม่มีทะเบียนลูกค้า)
                $table->string('customer_name', 255)->index();
                $table->text('customer_address')->nullable();
                $table->string('customer_tax_id', 30)->nullable();
                $table->string('customer_contact', 255)->nullable();
                $table->string('customer_phone', 50)->nullable();
                $table->string('payment_term', 100)->nullable();

                // คลังตั้งต้น
                $table->integer('branch_id_fk')->nullable();
                $table->integer('warehouse_id_fk')->nullable();

                $table->decimal('subtotal', 14, 2)->default(0);
                $table->decimal('discount', 14, 2)->default(0);
                $table->string('vat_mode', 10)->default('exclude'); // none | exclude | include
                $table->decimal('vat_rate', 5, 2)->default(7);
                $table->decimal('vat_amount', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->text('note')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('submitted_by')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('reject_note')->nullable();
                $table->unsignedBigInteger('rejected_by')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->unsignedBigInteger('cancelled_by')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancel_note')->nullable();
                $table->unsignedBigInteger('closed_by')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->text('close_note')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sales_order_items')) {
            Schema::create('sales_order_items', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('sales_order_id')->index();
                $table->integer('materials_id')->index();
                $table->string('sku_code', 50)->nullable();
                $table->string('name', 255);
                $table->string('unit_name', 50)->nullable();
                $table->integer('qty');
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('amount', 14, 2)->default(0);
                $table->integer('delivered_qty')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sales_order_deliveries')) {
            Schema::create('sales_order_deliveries', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->string('delivery_no', 30)->unique();
                $table->unsignedBigInteger('sales_order_id')->index();
                $table->string('status', 20)->default('active'); // active | void
                $table->date('delivered_date');
                $table->integer('branch_id_fk')->nullable();
                $table->integer('warehouse_id_fk')->nullable();
                $table->text('ship_to')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('delivered_by')->nullable();
                $table->text('void_note')->nullable();
                $table->unsignedBigInteger('voided_by')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sales_order_delivery_items')) {
            Schema::create('sales_order_delivery_items', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('delivery_id')->index();
                $table->unsignedBigInteger('sales_order_item_id')->index();
                $table->integer('materials_id');
                $table->integer('qty');
                $table->text('detail')->nullable(); // JSON [{stock_id, lot_number, lot_expired_date, amt}]
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('sales_order_delivery_items');
        Schema::dropIfExists('sales_order_deliveries');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
    }
}
