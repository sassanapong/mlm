<?php

namespace Tests\Feature\SalesOrder;

use App\Services\AdminPermission;
use Illuminate\Support\Facades\Schema;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class MigrationTest extends TestCase
{
    use SalesOrderTestSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
    }

    public function test_sales_order_tables_exist()
    {
        foreach (['sales_orders', 'sales_order_items', 'sales_order_deliveries', 'sales_order_delivery_items'] as $t) {
            $this->assertTrue(Schema::hasTable($t), $t);
        }
        $this->assertTrue(Schema::hasColumns('sales_order_deliveries', ['status', 'void_note', 'voided_by', 'voided_at']));
        $this->assertTrue(Schema::hasColumns('sales_orders', ['closed_by', 'closed_at', 'close_note', 'delivery_date']));
    }

    public function test_helpers_create_sku_and_lot()
    {
        $sku = $this->makeSku('SKU1');
        $lot = $this->makeLot($sku, 1, 10, '2027-01-01');
        $this->assertSame(10, (int) \DB::table('db_stocks')->where('id', $lot)->value('amt'));
    }

    public function test_acting_admin_super_and_non_super()
    {
        $this->actingAdmin(5, true);
        $this->assertTrue(AdminPermission::isSuper());
        $this->actingAdmin(6, false);
        $this->assertFalse(AdminPermission::isSuper());
        $this->assertSame(6, (int) auth('admin')->id());
    }
}
