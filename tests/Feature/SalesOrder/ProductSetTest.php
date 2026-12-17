<?php

namespace Tests\Feature\SalesOrder;

use App\Http\Controllers\Backend\SalesOrderController;
use App\Services\SalesOrderService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

/** SO ขายเป็นสินค้า (set จากเมนู Product) — ตัดสต็อก SKU ส่วนประกอบตอนส่งของ */
class ProductSetTest extends TestCase
{
    use SalesOrderTestSchema;

    protected $a;   // SKU A
    protected $b;   // SKU B
    protected $wh;
    protected $set; // 1 set = A×2 + B×1

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        $this->actingAdmin(1);
        $this->a = $this->makeSku('A', 'ห่อ');
        $this->b = $this->makeSku('B', 'ขวด');
        $this->wh = $this->makeWarehouse(1);
        $this->makeLot($this->a, $this->wh, 20, null, 'LA');
        $this->makeLot($this->b, $this->wh, 10, null, 'LB');
        $this->set = $this->makeSet('P1', [$this->a => 2, $this->b => 1], 450.0, 'ชุด');
    }

    /** SO อนุมัติแล้ว $items = [[product_id, qty], ...] คืน [soId, [itemId...]] */
    protected function approvedSo(array $items): array
    {
        $id = SalesOrderService::save([
            'customer_name' => 'ลูกค้า ก',
            'vat_mode' => 'none',
            'items' => array_map(fn ($r) => ['product_id' => $r[0], 'qty' => $r[1], 'unit_price' => 100], $items),
        ]);
        DB::table('sales_orders')->where('id', $id)->update(['status' => 'approved']);
        return [$id, DB::table('sales_order_items')->where('sales_order_id', $id)->orderBy('id')->pluck('id')->all()];
    }

    protected function header(): array
    {
        return ['branch_id_fk' => 1, 'warehouse_id_fk' => $this->wh];
    }

    protected function stock(int $sku): int
    {
        return (int) DB::table('db_stocks')->where('materials_id_fk', $sku)->sum('amt');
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

    public function test_save_stores_set_with_component_snapshot()
    {
        [$id] = $this->approvedSo([[$this->set, 3]]);
        $it = DB::table('sales_order_items')->where('sales_order_id', $id)->first();

        $this->assertSame($this->set, (int) $it->product_id);
        $this->assertSame(0, (int) $it->materials_id);
        $this->assertSame('P1', $it->sku_code);
        $this->assertSame('SET P1', $it->name);
        $this->assertSame('ชุด', $it->unit_name);
        $this->assertSame(3, (int) $it->qty);
        $parts = json_decode($it->components, true);
        $this->assertSame([[$this->a, 2], [$this->b, 1]], array_map(fn ($c) => [$c['materials_id'], $c['qty']], $parts));
        $this->assertSame('A', $parts[0]['sku_code']);
    }

    public function test_save_rejects_set_without_components_or_missing()
    {
        $empty = $this->makeSet('P0', []);
        $this->expectMsg(fn () => SalesOrderService::save(['customer_name' => 'ก', 'items' => [['product_id' => $empty, 'qty' => 1, 'unit_price' => 1]]]),
            'ยังไม่ได้ผูกวัตถุดิบ/SKU');
        $this->expectMsg(fn () => SalesOrderService::save(['customer_name' => 'ก', 'items' => [['product_id' => 9999, 'qty' => 1, 'unit_price' => 1]]]),
            'ไม่พบสินค้าที่เลือก');
        $this->assertSame(0, DB::table('sales_orders')->count());
    }

    public function test_deliver_set_issues_each_component_and_tracks_sets()
    {
        [$id, [$item]] = $this->approvedSo([[$this->set, 5]]);

        SalesOrderService::deliver($id, $this->header(), [$item => 2]);
        $this->assertSame(20 - 4, $this->stock($this->a));
        $this->assertSame(10 - 2, $this->stock($this->b));
        $this->assertSame(2, (int) DB::table('sales_order_items')->where('id', $item)->value('delivered_qty'));
        $this->assertSame('partial', DB::table('sales_orders')->where('id', $id)->value('status'));

        $rows = DB::table('sales_order_delivery_items')->orderBy('id')->get();
        $this->assertSame([[$this->a, 4, 2], [$this->b, 2, 2]],
            $rows->map(fn ($r) => [(int) $r->materials_id, (int) $r->qty, (int) $r->set_qty])->all());

        SalesOrderService::deliver($id, $this->header(), [$item => 3]);
        $this->assertSame(20 - 10, $this->stock($this->a));
        $this->assertSame(10 - 5, $this->stock($this->b));
        $this->assertSame('delivered', DB::table('sales_orders')->where('id', $id)->value('status'));

        $this->expectMsg(fn () => SalesOrderService::deliver($id, $this->header(), [$item => 1]), 'สถานะ');
    }

    public function test_shortage_in_any_component_blocks_and_writes_nothing()
    {
        // B มี 10 → ส่งได้สูงสุด 10 set แต่ A มี 20 → 10 set เช่นกัน; ขอ 11 set ต้องไม่ผ่าน (เมื่อห้ามติดลบ)
        $this->setAllowNegative(false);
        [$id, [$item]] = $this->approvedSo([[$this->set, 11]]);
        $this->expectMsg(fn () => SalesOrderService::deliver($id, $this->header(), [$item => 11]), 'ในคลังนี้ส่งได้');
        $this->assertSame(20, $this->stock($this->a));
        $this->assertSame(10, $this->stock($this->b));
        $this->assertSame(0, DB::table('sales_order_delivery_items')->count());
        $this->assertSame(0, DB::table('sales_order_deliveries')->count());
    }

    public function test_sku_shared_by_two_sets_is_checked_together()
    {
        $this->setAllowNegative(false);
        $other = $this->makeSet('P2', [$this->a => 5]); // ใช้ A ร่วมกัน
        [$id, [$i1, $i2]] = $this->approvedSo([[$this->set, 6], [$other, 2]]);
        // A ต้องใช้ 6×2 + 2×5 = 22 > 20
        $this->expectMsg(fn () => SalesOrderService::deliver($id, $this->header(), [$i1 => 6, $i2 => 2]), 'SKU A');
        $this->assertSame(20, $this->stock($this->a));
    }

    public function test_delivery_never_goes_negative_even_when_overselling_is_allowed()
    {
        $this->setAllowNegative(true);
        [$id, [$item]] = $this->approvedSo([[$this->set, 15]]); // A ต้องใช้ 30 มี 20
        $this->expectMsg(fn () => SalesOrderService::deliver($id, $this->header(), [$item => 15]), 'ส่งได้ 20');
        $this->assertSame(20, $this->stock($this->a));
        $this->assertSame(10, $this->stock($this->b));
        $this->assertSame(0, DB::table('sales_order_deliveries')->count());
    }

    public function test_void_set_delivery_restores_components_and_sets()
    {
        [$id, [$item]] = $this->approvedSo([[$this->set, 5]]);
        SalesOrderService::deliver($id, $this->header(), [$item => 2]);
        SalesOrderService::deliver($id, $this->header(), [$item => 3]);
        $last = DB::table('sales_order_deliveries')->orderByDesc('id')->value('id');

        SalesOrderService::voidDelivery($last, 'ส่งผิด');
        $this->assertSame(20 - 4, $this->stock($this->a));
        $this->assertSame(10 - 2, $this->stock($this->b));
        $this->assertSame(2, (int) DB::table('sales_order_items')->where('id', $item)->value('delivered_qty'));
        $this->assertSame('partial', DB::table('sales_orders')->where('id', $id)->value('status'));
    }

    public function test_recipe_change_after_save_does_not_change_delivery()
    {
        [$id, [$item]] = $this->approvedSo([[$this->set, 1]]);
        DB::table('product_materals')->where('product_id', $this->set)->where('matreials_id', $this->a)->update(['matreials_count' => 9]);

        SalesOrderService::deliver($id, $this->header(), [$item => 1]);
        $this->assertSame(20 - 2, $this->stock($this->a)); // ตามสูตรตอนบันทึก (×2) ไม่ใช่ ×9
    }

    public function test_product_options_only_mapped_sets_with_available_sets()
    {
        $this->makeSet('P0', []);
        $options = collect(SalesOrderService::productOptions())->keyBy('id');

        $this->assertSame([$this->set], $options->keys()->all());
        $opt = $options[$this->set];
        $this->assertSame('P1 - SET P1', $opt['label']);
        $this->assertSame(10, $opt['on_hand']); // min(20/2, 10/1)
        $this->assertSame('ชุด', $opt['unit_name']);
        $this->assertEqualsWithDelta(450.0, $opt['selling_price'], 0.001);
        $this->assertSame('A ×2, B ×1', $opt['components']);
    }

    public function test_sku_endpoint_returns_sets_for_product_and_item()
    {
        $c = app(SalesOrderController::class);
        $res = $c->sku(\Illuminate\Http\Request::create('/x', 'GET', ['product_id' => $this->set, 'warehouse_id' => $this->wh]))->getData(true);
        $this->assertNull($res['last_price']);
        $this->assertEqualsWithDelta(450.0, $res['selling_price'], 0.001);
        $this->assertSame(10, $res['on_hand']);
        $this->assertSame(10, $res['available']);
        $this->assertSame('ชุด', $res['unit_name']);

        [, [$item]] = $this->approvedSo([[$this->set, 1]]);
        $res = $c->sku(\Illuminate\Http\Request::create('/x', 'GET', ['item_id' => $item, 'warehouse_id' => $this->makeWarehouse(1)]))->getData(true);
        $this->assertSame(0, $res['available']); // คลังใหม่ไม่มีของ
        $this->assertSame(10, $res['on_hand']);
    }

    public function test_delivery_lines_group_components_under_set()
    {
        [$id, [$item]] = $this->approvedSo([[$this->set, 3]]);
        SalesOrderService::deliver($id, $this->header(), [$item => 3]);
        $do = DB::table('sales_order_deliveries')->value('id');

        $lines = SalesOrderService::deliveryLines([$do])[$do];
        $this->assertCount(1, $lines);
        $this->assertTrue($lines[0]['is_set']);
        $this->assertSame(3, $lines[0]['qty']);
        $this->assertSame('SET P1', $lines[0]['name']);
        $this->assertSame([['A', 6, 'LA'], ['B', 3, 'LB']],
            array_map(fn ($p) => [$p['sku_code'], $p['qty'], $p['lots'][0]['lot_number']], $lines[0]['parts']));
    }

    public function test_report_groups_by_product()
    {
        [$id, [$item]] = $this->approvedSo([[$this->set, 4]]);
        SalesOrderService::deliver($id, $this->header(), [$item => 1]);
        $r = SalesOrderService::report([]);
        $this->assertCount(1, $r['by_sku']);
        $row = array_values($r['by_sku'])[0];
        $this->assertSame(['P1', 'SET P1', 'ชุด', 4, 1, 3], [$row['sku_code'], $row['name'], $row['unit_name'], $row['qty'], $row['delivered_qty'], $row['outstanding_qty']]);
    }

    public function test_set_pages_render_with_stub_layout()
    {
        $dir = sys_get_temp_dir() . '/so_layout_' . uniqid();
        mkdir($dir . '/layouts/backend', 0777, true);
        file_put_contents($dir . '/layouts/backend/app_new.blade.php', "@yield('css')@yield('head_text')@yield('content')@yield('script')");
        app('view')->getFinder()->prependLocation($dir);
        config(['view.compiled' => $dir]);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        // routes/web.php โหลด web-backend.php ด้วย require_once → test ที่รันทีหลังต้องโหลดเอง
        if (!\Illuminate\Support\Facades\Route::has('sales_orders')) {
            \Illuminate\Support\Facades\Route::namespace('App\Http\Controllers')->group(base_path('routes/web-backend.php'));
        }
        app('router')->getRoutes()->refreshNameLookups();
        app('url')->setRoutes(app('router')->getRoutes());
        $this->actingAdmin(1, true);

        [$id, [$item]] = $this->approvedSo([[$this->set, 3]]);
        DB::table('sales_orders')->where('id', $id)->update(['status' => 'draft']);
        $c = app(SalesOrderController::class);
        $edit = $c->edit($id)->render();
        $this->assertStringContainsString('สินค้า (set)', $edit);
        $this->assertStringContainsString('P1 - SET P1', $edit);

        DB::table('sales_orders')->where('id', $id)->update(['status' => 'approved']);
        SalesOrderService::deliver($id, $this->header(), [$item => 1]);
        $show = $c->show($id)->render();
        $this->assertStringContainsString('ประกอบด้วย:', $show);
        $this->assertStringContainsString('ตัดสต็อก:', $show);
        $this->assertStringContainsString('data-item="' . $item . '"', $show);
    }
}
