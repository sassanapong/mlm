<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ใบสั่งซื้อ (PO) จากซัพพลายเออร์ — สร้างตารางใหม่เท่านั้น
 * สถานะ: draft → pending → approved → partial → received  (cancelled)
 */
class CreatePurchaseOrders extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('po_no', 30)->unique();
                $table->string('status', 20)->default('draft')->index();
                $table->date('order_date')->index();
                $table->date('expected_date')->nullable();

                // ผู้ขาย (บันทึกในใบ ไม่มีทะเบียนผู้ขาย)
                $table->string('supplier_name', 255)->index();
                $table->text('supplier_address')->nullable();
                $table->string('supplier_tax_id', 30)->nullable();
                $table->string('supplier_contact', 255)->nullable();
                $table->string('supplier_phone', 50)->nullable();
                $table->string('payment_term', 100)->nullable();

                // คลังที่จะรับเข้า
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
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('purchase_order_items')) {
            Schema::create('purchase_order_items', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('purchase_order_id')->index();
                $table->integer('materials_id')->index();
                $table->string('sku_code', 50)->nullable();
                $table->string('name', 255);
                $table->string('unit_name', 50)->nullable();
                $table->integer('qty');
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('amount', 14, 2)->default(0);
                $table->integer('received_qty')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('purchase_order_receipts')) {
            Schema::create('purchase_order_receipts', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('receipt_no', 30)->unique();
                $table->unsignedBigInteger('purchase_order_id')->index();
                $table->date('received_date');
                $table->integer('branch_id_fk')->nullable();
                $table->integer('warehouse_id_fk')->nullable();
                $table->string('supplier_doc_no', 100)->nullable(); // เลขใบส่งของ/ใบกำกับของผู้ขาย
                $table->text('note')->nullable();
                $table->unsignedBigInteger('received_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('purchase_order_receipt_items')) {
            Schema::create('purchase_order_receipt_items', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('receipt_id')->index();
                $table->unsignedBigInteger('purchase_order_item_id')->index();
                $table->integer('materials_id');
                $table->integer('qty');
                $table->string('lot_number', 255)->nullable();
                $table->date('lot_expired_date')->nullable();
                $table->unsignedBigInteger('stock_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        // ตั้งใจไม่ drop เพื่อกันเอกสาร PO หาย
    }
}
