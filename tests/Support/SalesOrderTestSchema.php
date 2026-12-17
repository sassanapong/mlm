<?php

namespace Tests\Support;

use App\Services\AdminPermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

/**
 * Test harness สำหรับ SO/Stock บน sqlite :memory:
 * ตารางเก่า (matreials, db_stocks, ...) ไม่มี migration ใน repo จึงสร้างแบบขั้นต่ำเอง
 * แล้วรันเฉพาะ migration ที่เกี่ยวข้อง (ไม่ใช้ migrate:fresh เพราะ migration เก่าไม่รองรับ sqlite)
 *
 * ใช้: `use SalesOrderTestSchema;` แล้วเรียก `$this->setUpSalesOrderSchema()` ใน setUp() หลัง parent::setUp()
 */
trait SalesOrderTestSchema
{
    /** ตารางเก่าขั้นต่ำ + migration ที่เกี่ยวข้อง */
    protected function setUpSalesOrderSchema(): void
    {
        $this->setUpLegacyTables();
        foreach (['2026_12_02_000001_create_admin_permission_tables',
                  '2026_12_02_000002_add_stock_management',
                  '2026_12_02_000003_create_purchase_orders',
                  '2026_12_10_000001_create_sales_orders',
                  '2026_12_14_000001_add_products_to_sales_order_items'] as $m) {
            $this->artisan('migrate', [
                '--path' => 'database/migrations/' . $m . '.php',
            ])->assertExitCode(0)->run();
        }
        AdminPermission::flush();
        \App\Services\StockService::flushSettings();
    }

    /** ตั้งค่า stock.allow_negative (ไม่ตั้ง = อนุญาตติดลบ ตามค่าเริ่มต้นของระบบ) */
    protected function setAllowNegative(bool $allow): void
    {
        DB::table('app_settings')->updateOrInsert(['key' => 'stock.allow_negative'], ['value' => $allow ? '1' : '0']);
        \App\Services\StockService::flushSettings();
    }

    protected function setUpLegacyTables(): void
    {
        Schema::create('matreials', function (Blueprint $t) {
            $t->increments('id');
            $t->string('materials_name')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->increments('id');
            $t->string('product_code')->nullable();
            $t->integer('unit_id')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('products_details', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('product_id_fk')->nullable();
            $t->string('product_name')->nullable();
            $t->integer('lang_id')->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('products_cost', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('product_id_fk')->nullable();
            $t->integer('business_location_id')->default(1);
            $t->decimal('selling_price', 14, 2)->nullable();
            $t->decimal('member_price', 14, 2)->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('dataset_product_unit', function (Blueprint $t) {
            $t->increments('id');
            $t->string('product_unit')->nullable();
            $t->integer('lang_id')->default(1);
            $t->tinyInteger('status')->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('member', function (Blueprint $t) {
            $t->increments('id');
            $t->string('username')->nullable();
            $t->timestamps();
        });
        Schema::create('db_orders', function (Blueprint $t) {
            $t->increments('id');
            $t->string('code_order')->nullable();
            $t->integer('order_status_id_fk')->nullable();
            $t->string('tracking_no')->nullable();
            $t->string('tracking_type')->nullable();
            $t->timestamps();
        });
        Schema::create('db_order_products_list', function (Blueprint $t) {
            $t->increments('id');
            $t->string('code_order')->nullable();
            $t->integer('product_id_fk')->nullable();
            $t->integer('amt')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('product_materals', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('product_id')->nullable();
            $t->integer('matreials_id')->nullable();
            $t->integer('matreials_count')->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('db_stocks', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('business_location_id_fk')->nullable();
            $t->integer('branch_id_fk')->nullable();
            $t->integer('warehouse_id_fk')->nullable();
            $t->integer('materials_id_fk')->nullable();
            $t->integer('product_unit_id_fk')->nullable();
            $t->string('lot_number')->nullable();
            $t->date('lot_expired_date')->nullable();
            $t->integer('amt')->default(0);
            $t->date('date_in_stock')->nullable();
            $t->integer('s_maker')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('db_stock_movement', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('stock_id_fk')->nullable();
            $t->string('ref_table')->nullable();
            $t->integer('ref_table_id')->nullable();
            $t->string('ref_doc')->nullable();
            $t->string('doc_no')->nullable();
            $t->dateTime('doc_date')->nullable();
            $t->integer('business_location_id_fk')->nullable();
            $t->integer('branch_id_fk')->nullable();
            $t->integer('materials_id_fk')->nullable();
            $t->string('lot_number')->nullable();
            $t->date('lot_expired_date')->nullable();
            $t->integer('amt')->default(0);
            $t->tinyInteger('in_out')->nullable();
            $t->integer('product_unit_id_fk')->nullable();
            $t->integer('warehouse_id_fk')->nullable();
            $t->tinyInteger('status')->nullable();
            $t->text('note')->nullable();
            $t->integer('action_user')->nullable();
            $t->dateTime('action_date')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('warehouse', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('branch_id_fk')->nullable();
            $t->string('w_code')->nullable();
            $t->string('w_name')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('branchs', function (Blueprint $t) {
            $t->increments('id');
            $t->string('b_code')->nullable();
            $t->string('b_name')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
    }

    protected function makeSku(string $code, string $unit = 'ห่อ'): int
    {
        return DB::table('matreials')->insertGetId([
            'materials_name' => 'SKU ' . $code,
            'sku_code' => $code,
            'unit_name' => $unit,
            'alert_qty' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * สร้างสินค้า (set) ในเมนู Product พร้อมส่วนประกอบ $components = [materials_id => qty ต่อ set]
     * $price = ราคาขาย (products_cost.selling_price), $unit = หน่วยของ set
     */
    protected function makeSet(string $code, array $components, ?float $price = null, string $unit = 'ชุด'): int
    {
        $unitId = DB::table('dataset_product_unit')->insertGetId(['product_unit' => $unit, 'lang_id' => 1, 'status' => 1]);
        $pid = DB::table('products')->insertGetId([
            'product_code' => $code,
            'unit_id' => $unitId,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('products_details')->insert(['product_id_fk' => $pid, 'product_name' => 'SET ' . $code, 'lang_id' => 1]);
        if ($price !== null) {
            DB::table('products_cost')->insert(['product_id_fk' => $pid, 'business_location_id' => 1, 'selling_price' => $price]);
        }
        foreach ($components as $mid => $qty) {
            DB::table('product_materals')->insert(['product_id' => $pid, 'matreials_id' => $mid, 'matreials_count' => $qty]);
        }
        return $pid;
    }

    protected function makeLot(int $sku, int $warehouseId, int $amt, ?string $exp = null, ?string $lot = 'L1', int $branchId = 1): int
    {
        return DB::table('db_stocks')->insertGetId([
            'business_location_id_fk' => 1,
            'branch_id_fk' => $branchId,
            'warehouse_id_fk' => $warehouseId,
            'materials_id_fk' => $sku,
            'lot_number' => $lot,
            'lot_expired_date' => $exp,
            'amt' => $amt,
            'date_in_stock' => now()->toDateString(),
            's_maker' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** สร้างคลัง (และแถว branchs ถ้ายังไม่มี) คืน warehouse.id */
    protected function makeWarehouse(int $branchId = 1): int
    {
        if (!DB::table('branchs')->where('id', $branchId)->exists()) {
            DB::table('branchs')->insert([
                'id' => $branchId,
                'b_code' => 'B' . $branchId,
                'b_name' => 'สาขา ' . $branchId,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return DB::table('warehouse')->insertGetId([
            'branch_id_fk' => $branchId,
            'w_name' => 'คลัง ' . uniqid(),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** ตั้งแอดมินที่ login (guard admin); super=true → มี role is_super */
    protected function actingAdmin(int $id, bool $super = false): void
    {
        $attrs = ['id' => $id, 'name' => 'admin' . $id, 'admin_role_id' => null];
        if ($super) {
            $roleId = DB::table('admin_roles')->insertGetId([
                'name' => 'test-super-' . $id . '-' . uniqid(),
                'is_super' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $attrs['admin_role_id'] = $roleId;
        }
        AdminPermission::flush();
        auth('admin')->setUser(new \Illuminate\Auth\GenericUser($attrs));
    }
}
