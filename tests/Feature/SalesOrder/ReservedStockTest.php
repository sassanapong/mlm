<?php

namespace Tests\Feature\SalesOrder;

use App\Http\Controllers\Backend\OrderController;
use App\Http\Controllers\Backend\StockSummaryController;
use App\Services\SalesOrderService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

/** ยอดสั่ง (จองไว้) และการตัดสต็อกจริงตอนส่งของ ทั้งบิลหน้าบ้านและ SO */
class ReservedStockTest extends TestCase
{
    use SalesOrderTestSchema;

    protected $sku;
    protected $wh;
    protected $pid; // 1 ชุด = SKU × 2

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        $this->actingAdmin(1, true);
        $this->sku = $this->makeSku('A');
        $this->wh = $this->makeWarehouse(1);
        $this->makeLot($this->sku, $this->wh, 10);
        $this->pid = $this->makeSet('P1', [$this->sku => 2]);
        DB::table('products')->where('id', $this->pid)->update(['stock_auto_deduct' => 1]);
    }

    protected function order(string $code, int $status, int $sets): int
    {
        DB::table('db_order_products_list')->insert(['code_order' => $code, 'product_id_fk' => $this->pid, 'amt' => $sets]);
        return DB::table('db_orders')->insertGetId(['code_order' => $code, 'order_status_id_fk' => $status]);
    }

    protected function so(int $sets): int
    {
        return SalesOrderService::save(['customer_name' => 'ก', 'vat_mode' => 'none',
            'items' => [['product_id' => $this->pid, 'qty' => $sets, 'unit_price' => 1]]]);
    }

    protected function reserved(): array
    {
        return StockService::reserved([$this->sku])[$this->sku];
    }

    protected function stock(): int
    {
        return StockService::onHand([$this->sku])[$this->sku];
    }

    public function test_paid_order_reserves_without_deducting_then_tracking_deducts()
    {
        $id = $this->order('O1', 2, 3);
        $this->assertSame(0, $this->reserved()['total']); // ยังไม่จ่ายเงิน = ไม่จอง

        DB::table('db_orders')->where('id', $id)->update(['order_status_id_fk' => 5]);
        $this->assertNull(StockService::syncOrder($id));
        StockService::reconcile();
        $this->assertSame(10, $this->stock());
        $this->assertSame(6, $this->reserved()['order']);

        StockService::shipOrder('O1', ['tracking_no' => 'T1', 'tracking_type' => 'Kerry']);
        $this->assertSame(4, $this->stock());
        $this->assertSame(0, $this->reserved()['total']);
        $row = DB::table('db_orders')->where('id', $id)->first();
        $this->assertSame(['T1', 7], [$row->tracking_no, (int) $row->order_status_id_fk]);

        StockService::shipOrder('O1', ['tracking_no' => 'T2']); // แก้เลขขนส่ง ไม่ตัดซ้ำ
        StockService::reconcile();
        $this->assertSame(4, $this->stock());
        $this->assertSame('T2', DB::table('db_orders')->where('id', $id)->value('tracking_no'));
    }

    public function test_short_stock_blocks_tracking_and_writes_nothing()
    {
        $id = $this->order('O1', 5, 6); // ต้องใช้ 12 มี 10
        try {
            StockService::shipOrder('O1', ['tracking_no' => 'T1']);
        } catch (RuntimeException $e) {
            $msg = $e->getMessage();
        }
        $this->assertStringContainsString('สต็อกไม่พอ', $msg ?? '');
        $row = DB::table('db_orders')->where('id', $id)->first();
        $this->assertSame([null, 5], [$row->tracking_no, (int) $row->order_status_id_fk]);
        $this->assertSame(10, $this->stock());
        $this->assertSame(0, DB::table('db_stock_movement')->count());
        $this->assertSame(12, $this->reserved()['total']);
    }

    public function test_unpaid_or_cancelled_order_cannot_ship()
    {
        foreach ([1, 2, 3, 8] as $status) {
            $this->order('O' . $status, $status, 1);
            $blocked = false;
            try {
                StockService::shipOrder('O' . $status, ['tracking_no' => 'T1']);
            } catch (RuntimeException $e) {
                $blocked = true;
            }
            $this->assertTrue($blocked, 'สถานะ ' . $status);
        }
        $this->assertSame(10, $this->stock());
    }

    public function test_order_before_cutoff_ships_without_stock()
    {
        $id = $this->order('OLD', 5, 99);
        DB::table('app_settings')->where('key', 'stock.order_cutoff_id')->update(['value' => $id]);
        $p = new \ReflectionProperty(StockService::class, 'cutoff');
        $p->setAccessible(true);
        $p->setValue(null, null);
        try {
            $this->assertSame(0, $this->reserved()['total']);
            StockService::shipOrder('OLD', ['tracking_no' => 'T1']);
            $this->assertSame(10, $this->stock());
        } finally {
            $p->setValue(null, null);
        }
    }

    public function test_reconcile_moves_old_paid_deduction_back_to_reserved()
    {
        $id = $this->order('O1', 7, 2);
        StockService::syncOrder($id);
        $this->assertSame(6, $this->stock());
        DB::table('db_orders')->where('id', $id)->update(['order_status_id_fk' => 5]); // เหมือนบิลที่ระบบเดิมตัดตอนจ่ายเงิน

        $this->assertSame(1, StockService::reconcile()['returned']);
        $this->assertSame(10, $this->stock());
        $this->assertSame(4, $this->reserved()['total']);
        $this->assertSame(0, StockService::reconcile()['returned']);
    }

    public function test_reconcile_never_goes_negative()
    {
        $this->order('O1', 7, 6);
        $this->assertSame(1, StockService::reconcile()['short']);
        $this->assertSame(10, $this->stock());
    }

    public function test_so_reserves_from_approval_until_delivered_voided_or_closed()
    {
        $id = $this->so(4);
        SalesOrderService::submit($id);
        $this->assertSame(0, $this->reserved()['so']);
        SalesOrderService::approve($id);
        $this->assertSame(8, $this->reserved()['so']);
        $this->assertSame(10, $this->stock());

        $item = DB::table('sales_order_items')->where('sales_order_id', $id)->value('id');
        $head = ['branch_id_fk' => 1, 'warehouse_id_fk' => $this->wh];
        SalesOrderService::deliver($id, $head, [$item => 1]);
        $this->assertSame([8, 6], [$this->stock(), $this->reserved()['so']]);

        SalesOrderService::voidDelivery(DB::table('sales_order_deliveries')->value('id'), 'ผิด');
        $this->assertSame([10, 8], [$this->stock(), $this->reserved()['so']]);

        SalesOrderService::deliver($id, $head, [$item => 1]);
        SalesOrderService::close($id, 'พอแล้ว');
        $this->assertSame([8, 0], [$this->stock(), $this->reserved()['so']]);
    }

    public function test_so_cancel_releases_reservation()
    {
        $id = $this->so(4);
        SalesOrderService::submit($id);
        SalesOrderService::approve($id);
        SalesOrderService::cancel($id, 'ลูกค้ายกเลิก');
        $this->assertSame(0, $this->reserved()['total']);
    }

    public function test_reserved_reduces_what_shop_can_sell()
    {
        $this->setAllowNegative(false);
        $this->order('O1', 5, 3); // จอง 6 เหลือขายได้ 4 = 2 ชุด
        $this->assertSame(2, StockService::availableSets([$this->pid])[$this->pid]);
        $this->assertNull(StockService::validateItems([$this->pid => 2]));
        $this->assertNotNull(StockService::validateItems([$this->pid => 3]));
    }

    public function test_import_skips_short_and_unknown_orders()
    {
        $this->order('O1', 5, 4);
        $this->order('O2', 5, 4); // เหลือ 2 ไม่พอ
        $import = new class {
            public function failures()
            {
                return [];
            }

            public function getdata()
            {
                return [
                    ['code_order' => 'O1', 'tracking_no' => 'T1'],
                    ['code_order' => 'O2', 'tracking_no' => 'T2'],
                    ['code_order' => 'XX', 'tracking_no' => 'T3'],
                ];
            }
        };
        $res = (new OrderController)->checkErrorImport($import)->getData(true);
        $this->assertSame(1, $res['shipped']);
        $this->assertCount(2, $res['skipped']);
        $this->assertSame(2, $this->stock());
        $this->assertSame(8, $this->reserved()['total']);
    }

    public function test_tracking_form_shows_error_when_short()
    {
        $this->order('O1', 5, 6);
        $req = Request::create('/x', 'POST', ['code_order' => 'O1', 'tracking_no' => 'T1', 'tracking_type' => 'Kerry']);
        (new OrderController)->tracking_no($req);
        $this->assertStringContainsString('สต็อกไม่พอ', (string) session('error'));
        $this->assertSame(10, $this->stock());
    }

    public function test_summary_rows_include_reserved()
    {
        $this->order('O1', 5, 1);
        $id = $this->so(2);
        SalesOrderService::submit($id);
        SalesOrderService::approve($id);
        $row = (new StockSummaryController)->index(new Request)->getData()['rows'][0];
        $this->assertSame(['order' => 2, 'so' => 4, 'total' => 6], $row->reserved);
    }

    public function test_status_badge_uses_stock_minus_reserved()
    {
        DB::table('matreials')->where('id', $this->sku)->update(['alert_qty' => 4]); // มี 10
        $state = function () {
            $all = [
                (new StockSummaryController)->index(new Request)->getData()['rows'][0]->state,
                StockService::materialOptions()[0]['state'],
                StockService::productSummary($this->pid)['items'][0]['state'],
            ];
            $this->assertCount(1, array_unique($all)); // ทุกหน้าต้องตรงกัน
            return $all[0];
        };
        $this->assertSame('ok', $state());
        $this->order('O1', 5, 3); // จอง 6 เหลือ 4
        $this->assertSame('low', $state());
        $this->order('O2', 5, 2); // จอง 10 เหลือ 0
        $this->assertSame('out', $state());
    }
}
