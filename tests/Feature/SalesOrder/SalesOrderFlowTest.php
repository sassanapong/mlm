<?php

namespace Tests\Feature\SalesOrder;

use App\Services\SalesOrderService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class SalesOrderFlowTest extends TestCase
{
    use SalesOrderTestSchema;

    protected $sku;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        $this->sku = $this->makeSku('S1', 'ห่อ');
        $this->actingAdmin(1);
    }

    protected function data(array $over = []): array
    {
        return $over + [
            'customer_name' => 'ลูกค้า ก',
            'order_date' => now()->toDateString(),
            'discount' => 20,
            'vat_mode' => 'exclude',
            'vat_rate' => 7,
            'items' => [['materials_id' => $this->sku, 'qty' => 3, 'unit_price' => 100, 'unit_name' => 'ลัง']],
        ];
    }

    protected function so(int $id)
    {
        return DB::table('sales_orders')->where('id', $id)->first();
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

    public function test_save_locks_unit_to_sku()
    {
        $id = SalesOrderService::save($this->data());
        $so = $this->so($id);
        $this->assertRegExp('/^SO-\d{6}-0001$/', $so->so_no);
        $this->assertSame('draft', $so->status);
        $this->assertEqualsWithDelta(299.60, (float) $so->total, 0.001);
        $item = DB::table('sales_order_items')->where('sales_order_id', $id)->first();
        $this->assertSame('ห่อ', $item->unit_name);
        $this->assertSame('S1', $item->sku_code);
        $this->assertSame('SKU S1', $item->name);
    }

    public function test_save_rejects_empty_items_and_missing_customer()
    {
        $this->expectMsg(fn () => SalesOrderService::save($this->data(['items' => [['materials_id' => $this->sku, 'qty' => 0, 'unit_price' => 5]]])), 'อย่างน้อย 1 รายการ');
        $this->expectMsg(fn () => SalesOrderService::save($this->data(['customer_name' => ' '])), 'กรุณาระบุชื่อลูกค้า');
        $this->expectMsg(fn () => SalesOrderService::save($this->data(['items' => [['materials_id' => 9999, 'qty' => 1, 'unit_price' => 5]]])), 'ไม่พบ');
    }

    public function test_edit_only_in_draft()
    {
        $id = SalesOrderService::save($this->data());
        SalesOrderService::save($this->data(['items' => [['materials_id' => $this->sku, 'qty' => 1, 'unit_price' => 10]]]), $id);
        $this->assertSame(1, DB::table('sales_order_items')->where('sales_order_id', $id)->count());
        SalesOrderService::submit($id);
        $this->expectMsg(fn () => SalesOrderService::save($this->data(), $id), 'แก้ไขได้เฉพาะ');
    }

    public function test_creator_cannot_approve_own()
    {
        $id = SalesOrderService::save($this->data());
        SalesOrderService::submit($id);
        $this->expectMsg(fn () => SalesOrderService::approve($id), 'ไม่สามารถอนุมัติ SO ที่ตนเองสร้างหรือส่งอนุมัติได้');
        $this->actingAdmin(2);
        SalesOrderService::approve($id);
        $this->assertSame('approved', $this->so($id)->status);
    }

    public function test_super_can_approve_own()
    {
        $this->actingAdmin(3, true);
        $id = SalesOrderService::save($this->data());
        SalesOrderService::submit($id);
        SalesOrderService::approve($id);
        $this->assertSame('approved', $this->so($id)->status);
    }

    public function test_reject_returns_to_draft()
    {
        $id = SalesOrderService::save($this->data());
        SalesOrderService::submit($id);
        SalesOrderService::reject($id, 'แก้ราคา');
        $so = $this->so($id);
        $this->assertSame('draft', $so->status);
        $this->assertSame('แก้ราคา', $so->reject_note);
        $this->expectMsg(fn () => SalesOrderService::approve($id), 'ทำรายการไม่ได้ เนื่องจาก SO อยู่ในสถานะ');
    }

    public function test_cancel_blocked_after_delivery()
    {
        $id = SalesOrderService::save($this->data());
        SalesOrderService::cancel($id, 'x');
        $this->assertSame('cancelled', $this->so($id)->status);

        $id2 = SalesOrderService::save($this->data());
        DB::table('sales_orders')->where('id', $id2)->update(['status' => 'approved']);
        DB::table('sales_order_items')->where('sales_order_id', $id2)->update(['delivered_qty' => 1]);
        $this->expectMsg(fn () => SalesOrderService::cancel($id2, 'x'), 'SO นี้ส่งของแล้ว ยกเลิกไม่ได้');
    }

    public function test_cancel_only_from_draft_pending_approved()
    {
        foreach (['draft', 'pending', 'approved'] as $st) {
            $id = SalesOrderService::save($this->data());
            DB::table('sales_orders')->where('id', $id)->update(['status' => $st]);
            SalesOrderService::cancel($id, 'ลูกค้ายกเลิก');
            $so = $this->so($id);
            $this->assertSame('cancelled', $so->status);
            $this->assertSame('ลูกค้ายกเลิก', $so->cancel_note);
        }
        foreach (['partial', 'delivered', 'closed', 'cancelled'] as $st) {
            $id = SalesOrderService::save($this->data());
            DB::table('sales_orders')->where('id', $id)->update(['status' => $st]);
            $this->expectMsg(fn () => SalesOrderService::cancel($id, 'x'), 'ทำรายการไม่ได้');
            $this->assertSame($st, $this->so($id)->status);
        }
    }

    public function test_reject_and_cancel_require_note()
    {
        $id = SalesOrderService::save($this->data());
        SalesOrderService::submit($id);
        $this->expectMsg(fn () => SalesOrderService::reject($id, ''), 'กรุณาระบุเหตุผล');
        $this->expectMsg(fn () => SalesOrderService::reject($id, "  \n"), 'กรุณาระบุเหตุผล');
        $this->assertSame('pending', $this->so($id)->status);
        $this->expectMsg(fn () => SalesOrderService::cancel($id, ' '), 'กรุณาระบุเหตุผล');
        $this->assertSame('pending', $this->so($id)->status);
        SalesOrderService::reject($id, '  แก้ราคา ');
        $this->assertSame('แก้ราคา', $this->so($id)->reject_note);
    }

    public function test_close_only_from_partial()
    {
        $id = SalesOrderService::save($this->data());
        $this->expectMsg(fn () => SalesOrderService::close($id, 'ปิด'), 'ทำรายการไม่ได้');
        DB::table('sales_orders')->where('id', $id)->update(['status' => 'partial']);
        $this->expectMsg(fn () => SalesOrderService::close($id, ' '), 'หมายเหตุ');
        SalesOrderService::close($id, 'ลูกค้าไม่รับเพิ่ม');
        $so = $this->so($id);
        $this->assertSame('closed', $so->status);
        $this->assertSame('ลูกค้าไม่รับเพิ่ม', $so->close_note);
        $this->assertSame(1, (int) $so->closed_by);
        $this->assertNotNull($so->closed_at);
    }

    public function test_last_price_ignores_cancelled()
    {
        $set = $this->makeSet('P1', [$this->sku => 2]);
        $a = SalesOrderService::save($this->data(['items' => [['product_id' => $set, 'qty' => 1, 'unit_price' => 50]]]));
        $b = SalesOrderService::save($this->data(['items' => [['product_id' => $set, 'qty' => 1, 'unit_price' => 70]]]));
        $this->assertEqualsWithDelta(70.0, SalesOrderService::lastPrice($set), 0.001);
        SalesOrderService::cancel($b, 'x');
        $this->assertEqualsWithDelta(50.0, SalesOrderService::lastPrice($set), 0.001);
        SalesOrderService::cancel($a, 'x');
        $this->assertNull(SalesOrderService::lastPrice($set));
    }

    public function test_customers_distinct_latest()
    {
        SalesOrderService::save($this->data(['customer_phone' => '111']));
        SalesOrderService::save($this->data(['customer_phone' => '222']));
        SalesOrderService::save($this->data(['customer_name' => 'ลูกค้า ข']));
        $list = SalesOrderService::customers();
        $this->assertCount(2, $list);
        $a = collect($list)->firstWhere('customer_name', 'ลูกค้า ก');
        $this->assertSame('222', $a['customer_phone']);
    }
}
