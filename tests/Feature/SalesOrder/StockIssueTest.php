<?php

namespace Tests\Feature\SalesOrder;

use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class StockIssueTest extends TestCase
{
    use SalesOrderTestSchema;

    protected $sku;
    protected $wh;
    protected $today;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        $this->sku = $this->makeSku('SKU1');
        $this->wh = $this->makeWarehouse(1);
        $this->today = now()->toDateString();
    }

    protected function ref(): array
    {
        return [
            'table' => 'sales_orders',
            'id' => 7,
            'doc_no' => 'SO-TEST',
            'ref_doc' => 'DO-TEST',
            'doc_date' => $this->today . ' 00:00:00',
            'note' => 'ส่งของตามใบขาย SO-TEST (DO-TEST)',
            'branch_id' => 1,
            'warehouse_id' => $this->wh,
        ];
    }

    protected function days(int $n): string
    {
        return now()->addDays($n)->toDateString();
    }

    protected function amt(int $stockId): int
    {
        return (int) DB::table('db_stocks')->where('id', $stockId)->value('amt');
    }

    public function test_available_excludes_expired_negative_and_nolot()
    {
        $other = $this->makeWarehouse(1);
        $this->makeLot($this->sku, $this->wh, 10, $this->days(-1), 'A');
        $this->makeLot($this->sku, $this->wh, 5, $this->today, 'B');
        $this->makeLot($this->sku, $this->wh, 7, null, 'C');
        $this->makeLot($this->sku, $this->wh, -3, null, StockService::SHORTAGE_LOT);
        $this->makeLot($this->sku, $other, 100, null, 'D');
        $deleted = $this->makeLot($this->sku, $this->wh, 40, null, 'E');
        DB::table('db_stocks')->where('id', $deleted)->update(['deleted_at' => now()]);

        $this->assertSame(12, StockService::available($this->sku, $this->wh, $this->today));
    }

    public function test_null_lot_number_is_available_and_issuable()
    {
        $n = $this->makeLot($this->sku, $this->wh, 6, null, null);
        $this->makeLot($this->sku, $this->wh, -3, null, StockService::SHORTAGE_LOT);

        $this->assertSame(6, StockService::available($this->sku, $this->wh, $this->today));
        StockService::issue($this->sku, 1, $this->wh, 4, $this->today, $this->ref());
        $this->assertSame(2, $this->amt($n));
    }

    public function test_lock_name_is_per_database_and_within_limit()
    {
        $name = StockService::lockName();
        $this->assertStringStartsWith('stock_write:', $name);
        $this->assertLessThanOrEqual(64, strlen($name));
    }

    public function test_issue_takes_fifo_by_expiry_and_skips_expired()
    {
        $near = $this->makeLot($this->sku, $this->wh, 4, $this->days(1), 'NEAR');
        $far = $this->makeLot($this->sku, $this->wh, 10, $this->days(30), 'FAR');
        $noExp = $this->makeLot($this->sku, $this->wh, 10, null, 'NOEXP');
        $expired = $this->makeLot($this->sku, $this->wh, 50, $this->days(-1), 'OLD');

        $detail = StockService::issue($this->sku, 1, $this->wh, 6, $this->today, $this->ref());

        $this->assertSame([
            ['stock_id' => $near, 'lot_number' => 'NEAR', 'lot_expired_date' => $this->days(1), 'amt' => 4],
            ['stock_id' => $far, 'lot_number' => 'FAR', 'lot_expired_date' => $this->days(30), 'amt' => 2],
        ], $detail);
        $this->assertSame(0, $this->amt($near));
        $this->assertSame(8, $this->amt($far));
        $this->assertSame(10, $this->amt($noExp));
        $this->assertSame(50, $this->amt($expired));

        $mv = DB::table('db_stock_movement')->orderBy('id')->get();
        $this->assertCount(2, $mv);
        foreach ($mv as $m) {
            $this->assertSame(2, (int) $m->in_out);
            $this->assertSame('sales_orders', $m->ref_table);
            $this->assertSame(7, (int) $m->ref_table_id);
            $this->assertSame('DO-TEST', $m->ref_doc);
            $this->assertSame('SO-TEST', $m->doc_no);
            $this->assertSame($this->sku, (int) $m->materials_id_fk);
            $this->assertSame($this->wh, (int) $m->warehouse_id_fk);
        }
        $this->assertSame([4, 2], $mv->pluck('amt')->map(function ($a) { return (int) $a; })->all());
        $this->assertSame([$near, $far], $mv->pluck('stock_id_fk')->map(function ($a) { return (int) $a; })->all());
    }

    public function test_issue_throws_when_short()
    {
        $a = $this->makeLot($this->sku, $this->wh, 3, null, 'A');
        $old = $this->makeLot($this->sku, $this->wh, 20, $this->days(-1), 'OLD');

        try {
            StockService::issue($this->sku, 1, $this->wh, 5, $this->today, $this->ref());
            $this->fail('expected RuntimeException');
        } catch (\RuntimeException $e) {
            $this->assertNotSame('', $e->getMessage());
        }
        $this->assertSame(3, $this->amt($a));
        $this->assertSame(20, $this->amt($old));
        $this->assertSame(0, DB::table('db_stock_movement')->count());
    }

    public function test_restore_returns_to_same_lots()
    {
        $a = $this->makeLot($this->sku, $this->wh, 4, $this->days(1), 'A');
        $b = $this->makeLot($this->sku, $this->wh, 10, $this->days(30), 'B');
        $detail = StockService::issue($this->sku, 1, $this->wh, 6, $this->today, $this->ref());

        StockService::restore($detail, ['note' => 'ยกเลิกใบส่งของ DO-TEST', 'materials_id' => $this->sku] + $this->ref());

        $this->assertSame(4, $this->amt($a));
        $this->assertSame(10, $this->amt($b));
        $this->assertSame(2, DB::table('db_stocks')->count());
        $in = DB::table('db_stock_movement')->where('in_out', 1)->orderBy('id')->get();
        $this->assertCount(2, $in);
        $this->assertSame([4, 2], $in->pluck('amt')->map(function ($a) { return (int) $a; })->all());
        $this->assertSame('sales_orders', $in[0]->ref_table);
        $this->assertSame('DO-TEST', $in[0]->ref_doc);
        $this->assertSame('SO-TEST', $in[0]->doc_no);
    }

    public function test_restore_recreates_missing_lot()
    {
        $a = $this->makeLot($this->sku, $this->wh, 5, $this->days(10), 'LOT-X');
        $detail = StockService::issue($this->sku, 1, $this->wh, 5, $this->today, $this->ref());
        DB::table('db_stocks')->where('id', $a)->update(['deleted_at' => now()]);

        StockService::restore($detail, $this->ref());

        $this->assertSame(0, $this->amt($a));
        $new = DB::table('db_stocks')->whereNull('deleted_at')->get();
        $this->assertCount(1, $new);
        $this->assertNotEquals($a, $new[0]->id);
        $this->assertSame('LOT-X', $new[0]->lot_number);
        $this->assertSame($this->days(10), $new[0]->lot_expired_date);
        $this->assertSame(5, (int) $new[0]->amt);
        $this->assertSame($this->sku, (int) $new[0]->materials_id_fk);
        $this->assertSame($this->wh, (int) $new[0]->warehouse_id_fk);
        $this->assertSame(1, (int) $new[0]->branch_id_fk);

        $in = DB::table('db_stock_movement')->where('in_out', 1)->get();
        $this->assertCount(1, $in);
        $this->assertSame((int) $new[0]->id, (int) $in[0]->stock_id_fk);
        $this->assertSame('sales_orders', $in[0]->ref_table);
        $this->assertSame('DO-TEST', $in[0]->ref_doc);
        $this->assertSame('SO-TEST', $in[0]->doc_no);
    }

    public function test_restore_recreates_hard_deleted_lot_using_ref_material()
    {
        $a = $this->makeLot($this->sku, $this->wh, 5, null, 'LOT-Y');
        $detail = StockService::issue($this->sku, 1, $this->wh, 3, $this->today, $this->ref());
        DB::table('db_stocks')->where('id', $a)->delete();

        StockService::restore($detail, ['materials_id' => $this->sku] + $this->ref());

        $new = DB::table('db_stocks')->get();
        $this->assertCount(1, $new);
        $this->assertSame('LOT-Y', $new[0]->lot_number);
        $this->assertNull($new[0]->lot_expired_date);
        $this->assertSame(3, (int) $new[0]->amt);
    }

    public function test_order_movement_unchanged()
    {
        $a = $this->makeLot($this->sku, $this->wh, 9, $this->days(5), 'A');
        $lot = DB::table('db_stocks')->where('id', $a)->first();
        $order = (object) ['id' => 55, 'code_order' => 'ORD-0055'];

        $m = new \ReflectionMethod(StockService::class, 'movement');
        $m->setAccessible(true);
        $m->invoke(null, $lot, 3, 2, [
            'table' => 'db_orders',
            'id' => $order->id,
            'doc_no' => $order->code_order,
            'ref_doc' => $order->code_order,
        ], 'ตัดสต็อกอัตโนมัติจากคำสั่งซื้อ');

        $row = DB::table('db_stock_movement')->first();
        $this->assertSame('db_orders', $row->ref_table);
        $this->assertSame(55, (int) $row->ref_table_id);
        $this->assertSame('ORD-0055', $row->ref_doc);
        $this->assertSame('ORD-0055', $row->doc_no);
        $this->assertNotNull($row->doc_date);
        $this->assertSame(3, (int) $row->amt);
        $this->assertSame(2, (int) $row->in_out);
        $this->assertSame('A', $row->lot_number);
        $this->assertSame($this->wh, (int) $row->warehouse_id_fk);
        $this->assertSame('ตัดสต็อกอัตโนมัติจากคำสั่งซื้อ', $row->note);
    }

    public function test_sync_order_deduct_and_give_back_still_write_order_movements()
    {
        \Illuminate\Support\Facades\Schema::create('db_order_products_list', function ($t) {
            $t->increments('id');
            $t->string('code_order')->nullable();
            $t->integer('product_id_fk')->nullable();
            $t->integer('amt')->default(0);
            $t->softDeletes();
        });
        $pid = DB::table('products')->insertGetId(['status' => 1, 'stock_auto_deduct' => 1]);
        DB::table('product_materals')->insert(['product_id' => $pid, 'matreials_id' => $this->sku, 'matreials_count' => 2]);
        $lot = $this->makeLot($this->sku, $this->wh, 3, null, 'A');
        $orderId = DB::table('db_orders')->insertGetId(['code_order' => 'ORD-9', 'order_status_id_fk' => 4]);
        DB::table('db_order_products_list')->insert(['code_order' => 'ORD-9', 'product_id_fk' => $pid, 'amt' => 2]);

        $this->assertSame('deducted', StockService::syncOrder($orderId));
        $this->assertSame(0, $this->amt($lot));
        $noLot = DB::table('db_stocks')->where('lot_number', StockService::SHORTAGE_LOT)->first();
        $this->assertSame(-1, (int) $noLot->amt);
        $out = DB::table('db_stock_movement')->where('in_out', 2)->orderBy('id')->get();
        $this->assertCount(2, $out);
        foreach ($out as $m) {
            $this->assertSame('db_orders', $m->ref_table);
            $this->assertSame($orderId, (int) $m->ref_table_id);
            $this->assertSame('ORD-9', $m->ref_doc);
            $this->assertSame('ORD-9', $m->doc_no);
        }

        DB::table('db_orders')->where('id', $orderId)->update(['order_status_id_fk' => 2]);
        $this->assertSame('returned', StockService::syncOrder($orderId));
        $this->assertSame(3, $this->amt($lot));
        $this->assertSame(0, (int) DB::table('db_stocks')->where('id', $noLot->id)->value('amt'));
        $back = DB::table('db_stock_movement')->where('in_out', 1)->get();
        $this->assertCount(2, $back);
        $this->assertSame(['db_orders'], $back->pluck('ref_table')->unique()->values()->all());
        $this->assertSame('คืนสต็อกจากการยกเลิกคำสั่งซื้อ', $back[0]->note);
    }

    public function test_with_lock_returns_value_and_nests()
    {
        $r = StockService::withLock(function () {
            return StockService::withLock(function () {
                return 'ok';
            }) . '!';
        });
        $this->assertSame('ok!', $r);
    }
}
