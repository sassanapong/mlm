<?php

namespace Tests\Feature\SalesOrder;

use App\Services\SalesOrderService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use SalesOrderTestSchema;

    protected $sku;
    protected $wh;
    protected $lot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        $this->actingAdmin(1);
        $this->sku = $this->makeSku('S1', 'ห่อ');
        $this->wh = $this->makeWarehouse(1);
        $this->lot = $this->makeLot($this->sku, $this->wh, 20, null, 'L1');
        $this->setAllowNegative(false); // test ชุดนี้ตรวจกรณีห้ามติดลบ (กรณีติดลบได้อยู่ใน ProductSetTest)
    }

    /** SO อนุมัติแล้ว; $items = [[materials_id, qty], ...] คืน [soId, [itemId...]] */
    protected function approvedSo(array $items = null): array
    {
        $items = $items ?? [[$this->sku, 10]];
        $id = SalesOrderService::save([
            'customer_name' => 'ลูกค้า ก',
            'customer_address' => '1 ถนนสุขุมวิท',
            'vat_mode' => 'none',
            'items' => array_map(fn ($r) => ['materials_id' => $r[0], 'qty' => $r[1], 'unit_price' => 10], $items),
        ]);
        DB::table('sales_orders')->where('id', $id)->update(['status' => 'approved']);
        $itemIds = DB::table('sales_order_items')->where('sales_order_id', $id)->orderBy('id')->pluck('id')->all();
        return [$id, $itemIds];
    }

    protected function header(array $over = []): array
    {
        return $over + ['branch_id_fk' => 1, 'warehouse_id_fk' => $this->wh];
    }

    protected function status(int $soId): string
    {
        return DB::table('sales_orders')->where('id', $soId)->value('status');
    }

    protected function stock(): int
    {
        return (int) DB::table('db_stocks')->where('materials_id_fk', $this->sku)->sum('amt');
    }

    protected function expectMsg(callable $fn, string $needle)
    {
        try {
            $fn();
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
            return;
        }
        $this->fail('expected RuntimeException');
    }

    /** snapshot ของทุกอย่างที่การส่งของเขียน */
    protected function snapshot(int $soId): array
    {
        return [
            DB::table('db_stocks')->orderBy('id')->pluck('amt', 'id')->all(),
            DB::table('db_stock_movement')->count(),
            DB::table('sales_order_deliveries')->count(),
            DB::table('sales_order_delivery_items')->count(),
            DB::table('sales_order_items')->where('sales_order_id', $soId)->orderBy('id')->pluck('delivered_qty', 'id')->all(),
            $this->status($soId),
        ];
    }

    /** เก็บ SQL ที่เขียนลงตาราง (เพื่อพิสูจน์ว่าไม่ได้เขียนแล้ว rollback — MyISAM ไม่ rollback) */
    protected function captureWrites(callable $fn): array
    {
        $writes = [];
        DB::listen(function ($q) use (&$writes) {
            if (preg_match('/^\s*(insert|update|delete)/i', $q->sql)) {
                $writes[] = $q->sql;
            }
        });
        $fn();
        return $writes;
    }

    public function test_deliver_partial_then_full()
    {
        [$so, [$item]] = $this->approvedSo();

        $no = SalesOrderService::deliver($so, $this->header(['note' => 'งวด 1']), [$item => 4]);
        $this->assertRegExp('/^DO-\d{6}-0001$/', $no);
        $this->assertSame('partial', $this->status($so));
        $this->assertSame(16, $this->stock());

        $do = DB::table('sales_order_deliveries')->where('delivery_no', $no)->first();
        $this->assertSame('active', $do->status);
        $this->assertSame((int) $so, (int) $do->sales_order_id);
        $this->assertSame(now()->toDateString(), substr($do->delivered_date, 0, 10));
        $this->assertSame('1 ถนนสุขุมวิท', $do->ship_to);
        $this->assertSame(1, (int) $do->delivered_by);
        $this->assertSame((int) $this->wh, (int) $do->warehouse_id_fk);

        $di = DB::table('sales_order_delivery_items')->where('delivery_id', $do->id)->first();
        $this->assertSame(4, (int) $di->qty);
        $this->assertSame((int) $this->sku, (int) $di->materials_id);
        $detail = json_decode($di->detail, true);
        $this->assertSame([['stock_id' => (int) $this->lot, 'lot_number' => 'L1', 'lot_expired_date' => null, 'amt' => 4]], $detail);

        $mv = DB::table('db_stock_movement')->first();
        $this->assertSame('sales_orders', $mv->ref_table);
        $this->assertSame((int) $so, (int) $mv->ref_table_id);
        $this->assertSame(DB::table('sales_orders')->where('id', $so)->value('so_no'), $mv->doc_no);
        $this->assertSame($no, $mv->ref_doc);
        $this->assertSame(2, (int) $mv->in_out);
        $this->assertSame(4, (int) $mv->amt);

        $no2 = SalesOrderService::deliver($so, $this->header(['ship_to' => 'โกดังลูกค้า']), [$item => 6]);
        $this->assertRegExp('/^DO-\d{6}-0002$/', $no2);
        $this->assertSame('delivered', $this->status($so));
        $this->assertSame(10, $this->stock());
        $this->assertSame(10, (int) DB::table('sales_order_items')->where('id', $item)->value('delivered_qty'));
        $this->assertSame('โกดังลูกค้า', DB::table('sales_order_deliveries')->where('delivery_no', $no2)->value('ship_to'));

        // ส่งครบแล้ว ส่งต่อไม่ได้
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$item => 1]), 'ทำรายการไม่ได้');
    }

    public function test_deliver_only_from_approved_or_partial()
    {
        [$so, [$item]] = $this->approvedSo();
        DB::table('sales_orders')->where('id', $so)->update(['status' => 'pending']);
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$item => 1]), 'ทำรายการไม่ได้');
        $this->assertSame(20, $this->stock());
    }

    public function test_deliver_rejects_over_remaining()
    {
        [$so, [$item]] = $this->approvedSo();
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$item => 11]), '"SKU S1" ส่งได้อีกไม่เกิน 10 ห่อ');
        SalesOrderService::deliver($so, $this->header(), [$item => 7]);
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$item => 4]), '"SKU S1" ส่งได้อีกไม่เกิน 3 ห่อ');
        $this->assertSame(13, $this->stock());
    }

    public function test_deliver_requires_lines()
    {
        [$so, [$item]] = $this->approvedSo();
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$item => 0]), 'กรุณาระบุจำนวนที่ส่งอย่างน้อย 1 รายการ');
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), []), 'กรุณาระบุจำนวนที่ส่งอย่างน้อย 1 รายการ');
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [99999 => 1]), 'รายการสินค้าไม่ตรงกับ SO');
    }

    public function test_same_sku_two_lines_checked_together()
    {
        DB::table('db_stocks')->where('id', $this->lot)->update(['amt' => 5]);
        [$so, $items] = $this->approvedSo([[$this->sku, 3], [$this->sku, 3]]);
        $before = $this->snapshot($so);

        $writes = $this->captureWrites(function () use ($so, $items) {
            $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$items[0] => 3, $items[1] => 3]), '"SKU S1" ในคลังนี้ส่งได้ 5 ห่อ');
        });

        $this->assertSame([], $writes);
        $this->assertSame($before, $this->snapshot($so));
    }

    public function test_failed_delivery_writes_nothing()
    {
        $sku2 = $this->makeSku('S2', 'ขวด');
        $this->makeLot($sku2, $this->wh, 2, null, 'X1');
        $this->makeLot($sku2, $this->wh, 50, now()->subDay()->toDateString(), 'X-EXP'); // หมดอายุ ไม่นับ
        [$so, $items] = $this->approvedSo([[$this->sku, 5], [$sku2, 5]]);
        $before = $this->snapshot($so);

        $writes = $this->captureWrites(function () use ($so, $items) {
            $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$items[0] => 5, $items[1] => 3]), '"SKU S2" ในคลังนี้ส่งได้ 2 ขวด');
        });

        $this->assertSame([], $writes);
        $this->assertSame($before, $this->snapshot($so));
    }

    public function test_available_counts_only_selected_warehouse()
    {
        $other = $this->makeWarehouse(1);
        [$so, [$item]] = $this->approvedSo();
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(['warehouse_id_fk' => $other]), [$item => 1]), 'ในคลังนี้ส่งได้ 0 ห่อ');
    }

    public function test_inactive_or_deleted_warehouse_rejected_and_nothing_written()
    {
        [$so, [$item]] = $this->approvedSo();
        $before = $this->snapshot($so);

        DB::table('warehouse')->where('id', $this->wh)->update(['status' => 0]);
        $writes = $this->captureWrites(function () use ($so, $item) {
            $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$item => 1]), 'ไม่พร้อมใช้งาน');
        });
        $this->assertSame([], $writes);

        DB::table('warehouse')->where('id', $this->wh)->update(['status' => 1, 'deleted_at' => now()]);
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(), [$item => 1]), 'ไม่พร้อมใช้งาน');

        $this->assertSame($before, $this->snapshot($so));
    }

    public function test_warehouse_must_belong_to_branch()
    {
        [$so, [$item]] = $this->approvedSo();
        $wh2 = $this->makeWarehouse(2);
        $this->expectMsg(fn () => SalesOrderService::deliver($so, $this->header(['warehouse_id_fk' => $wh2]), [$item => 1]), 'คลังที่เลือกไม่อยู่ในสาขานี้');
        $this->expectMsg(fn () => SalesOrderService::deliver($so, ['branch_id_fk' => 1], [$item => 1]), 'กรุณาเลือกสาขาและคลังที่ส่งของ');
        $this->expectMsg(fn () => SalesOrderService::deliver($so, ['warehouse_id_fk' => $this->wh], [$item => 1]), 'กรุณาเลือกสาขาและคลังที่ส่งของ');
        $this->assertSame(20, $this->stock());
        $this->assertSame(0, DB::table('sales_order_deliveries')->count());
    }

    public function test_void_restores_stock_and_status()
    {
        // ส่งครบในใบเดียว แล้ว void → approved
        [$so, [$item]] = $this->approvedSo();
        $no = SalesOrderService::deliver($so, $this->header(), [$item => 10]);
        $this->assertSame('delivered', $this->status($so));
        $this->assertSame(10, $this->stock());
        $doId = DB::table('sales_order_deliveries')->where('delivery_no', $no)->value('id');

        SalesOrderService::voidDelivery($doId, 'ออกผิด');
        $this->assertSame(20, $this->stock());
        $this->assertSame(20, (int) DB::table('db_stocks')->where('id', $this->lot)->value('amt'));
        $this->assertSame('approved', $this->status($so));
        $this->assertSame(0, (int) DB::table('sales_order_items')->where('id', $item)->value('delivered_qty'));
        $do = DB::table('sales_order_deliveries')->where('id', $doId)->first();
        $this->assertSame('void', $do->status);
        $this->assertSame('ออกผิด', $do->void_note);
        $this->assertSame(1, (int) $do->voided_by);
        $this->assertNotNull($do->voided_at);

        $mv = DB::table('db_stock_movement')->where('in_out', 1)->first();
        $this->assertSame('sales_orders', $mv->ref_table);
        $this->assertSame($no, $mv->ref_doc);
        $this->assertSame(10, (int) $mv->amt);
        $this->assertSame('ยกเลิกใบส่งของ ' . $no, $mv->note);

        // 2 DO: void ตัวหลัง → partial
        $a = SalesOrderService::deliver($so, $this->header(), [$item => 4]);
        $b = SalesOrderService::deliver($so, $this->header(), [$item => 6]);
        $this->assertSame('delivered', $this->status($so));
        SalesOrderService::voidDelivery(DB::table('sales_order_deliveries')->where('delivery_no', $b)->value('id'), 'ส่งซ้ำ');
        $this->assertSame('partial', $this->status($so));
        $this->assertSame(16, $this->stock());
        $this->assertSame(4, (int) DB::table('sales_order_items')->where('id', $item)->value('delivered_qty'));

        // void ตัวที่เหลือ → approved
        SalesOrderService::voidDelivery(DB::table('sales_order_deliveries')->where('delivery_no', $a)->value('id'), 'ยกเลิก');
        $this->assertSame('approved', $this->status($so));
        $this->assertSame(20, $this->stock());
    }

    public function test_void_partial_delivery_back_to_approved()
    {
        [$so, [$item]] = $this->approvedSo();
        $no = SalesOrderService::deliver($so, $this->header(), [$item => 3]);
        SalesOrderService::voidDelivery(DB::table('sales_order_deliveries')->where('delivery_no', $no)->value('id'), 'x');
        $this->assertSame('approved', $this->status($so));
        $this->assertSame(20, $this->stock());
    }

    public function test_void_recreates_deleted_lot()
    {
        [$so, [$item]] = $this->approvedSo();
        $no = SalesOrderService::deliver($so, $this->header(), [$item => 10]);
        DB::table('db_stocks')->where('id', $this->lot)->delete(); // ลบถาวร
        SalesOrderService::voidDelivery(DB::table('sales_order_deliveries')->where('delivery_no', $no)->value('id'), 'x');

        $lot = DB::table('db_stocks')->where('materials_id_fk', $this->sku)->whereNull('deleted_at')->first();
        $this->assertNotNull($lot);
        $this->assertSame('L1', $lot->lot_number);
        $this->assertSame((int) $this->wh, (int) $lot->warehouse_id_fk);
        $this->assertSame(1, (int) $lot->branch_id_fk);
        $this->assertSame(10, (int) $lot->amt);
    }

    public function test_void_requires_note()
    {
        [$so, [$item]] = $this->approvedSo();
        $no = SalesOrderService::deliver($so, $this->header(), [$item => 3]);
        $doId = DB::table('sales_order_deliveries')->where('delivery_no', $no)->value('id');
        $this->expectMsg(fn () => SalesOrderService::voidDelivery($doId, '  '), 'กรุณาระบุเหตุผลการยกเลิกใบส่งของ');
        $this->assertSame(17, $this->stock());
        $this->assertSame('active', DB::table('sales_order_deliveries')->where('id', $doId)->value('status'));
    }

    public function test_void_rejected_when_closed()
    {
        [$so, [$item]] = $this->approvedSo();
        $no = SalesOrderService::deliver($so, $this->header(), [$item => 3]);
        SalesOrderService::close($so, 'ลูกค้าไม่รับเพิ่ม');
        $doId = DB::table('sales_order_deliveries')->where('delivery_no', $no)->value('id');
        $this->expectMsg(fn () => SalesOrderService::voidDelivery($doId, 'x'), 'SO ปิดใบแล้ว ยกเลิกใบส่งของไม่ได้');
        $this->assertSame(17, $this->stock());
        $this->assertSame('active', DB::table('sales_order_deliveries')->where('id', $doId)->value('status'));
        $this->assertSame('closed', $this->status($so));
    }

    public function test_void_twice_rejected()
    {
        [$so, [$item]] = $this->approvedSo();
        $no = SalesOrderService::deliver($so, $this->header(), [$item => 3]);
        $doId = DB::table('sales_order_deliveries')->where('delivery_no', $no)->value('id');
        SalesOrderService::voidDelivery($doId, 'x');
        $this->expectMsg(fn () => SalesOrderService::voidDelivery($doId, 'x'), 'ใบส่งของนี้ถูกยกเลิกแล้ว');
        $this->assertSame(20, $this->stock());
        $this->assertSame(1, DB::table('db_stock_movement')->where('in_out', 1)->count());
        $this->expectMsg(fn () => SalesOrderService::voidDelivery(99999, 'x'), 'ไม่พบใบส่งของ');
    }
}
