<?php

namespace Tests\Feature\SalesOrder;

use App\Http\Controllers\Backend\SalesOrderController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class RoutesPermissionTest extends TestCase
{
    use SalesOrderTestSchema;

    const NAMES = [
        'sales_orders', 'sales_orders_create', 'sales_orders_store', 'sales_orders_report', 'sales_orders_report_excel',
        'sales_orders_sku', 'sales_orders_show', 'sales_orders_edit', 'sales_orders_update', 'sales_orders_submit',
        'sales_orders_approve', 'sales_orders_reject', 'sales_orders_cancel', 'sales_orders_close', 'sales_orders_deliver',
        'sales_orders_void_delivery', 'sales_orders_pdf', 'sales_orders_delivery_pdf',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        $this->ensureBackendRoutes();
    }

    /**
     * routes/web.php โหลด web-backend.php ด้วย require_once จึงมีเฉพาะ app ตัวแรกของ process;
     * test ที่รันหลังจากนั้นต้องโหลดซ้ำเอง (ไม่งั้นผลขึ้นกับลำดับการรัน)
     */
    protected function ensureBackendRoutes(): void
    {
        if (!Route::has('sales_orders')) {
            Route::namespace('App\Http\Controllers')->group(base_path('routes/web-backend.php'));
        }
        app('router')->getRoutes()->refreshNameLookups();
        app('url')->setRoutes(app('router')->getRoutes());
    }

    public function test_all_so_routes_registered()
    {
        foreach (self::NAMES as $n) {
            $this->assertTrue(Route::has($n), $n);
        }
    }

    public function test_every_so_route_is_in_permissions()
    {
        $covered = [];
        foreach (config('admin_permissions.groups') as $group) {
            foreach ($group['items'] ?? [] as $item) {
                $covered = array_merge($covered, $item['routes'] ?? []);
            }
        }
        foreach (Route::getRoutes() as $r) {
            $name = $r->getName();
            if ($name && strpos($name, 'sales_orders') === 0) {
                $this->assertContains($name, $covered, $name);
            }
        }
        foreach (self::NAMES as $n) {
            $this->assertContains($n, $covered, $n);
        }
    }

    public function test_sku_route_is_allowed_for_deliver_permission()
    {
        $this->assertContains('sales_orders_sku', config('admin_permissions.groups.sales_order.items')['so.deliver']['routes']);
    }

    public function test_store_then_show_renders()
    {
        $this->actingAdmin(1, true);
        $sku = $this->makeSku('S1', 'ห่อ');
        $payload = [
            'customer_name' => 'ลูกค้า ก', 'order_date' => now()->toDateString(), 'vat_mode' => 'exclude', 'vat_rate' => 7,
            'discount' => 0, 'action' => 'draft',
            'items' => [['materials_id' => $sku, 'qty' => 2, 'unit_price' => 50]],
        ];
        $c = app(SalesOrderController::class);
        $resp = $c->store(\Illuminate\Http\Request::create('/x', 'POST', $payload));
        $id = DB::table('sales_orders')->value('id');
        $this->assertSame(route('sales_orders_show', $id), $resp->getTargetUrl());

        $view = $c->show($id);
        $this->assertSame('backend.sales_order.show', $view->name());
        $data = $view->getData();
        $this->assertSame('draft', $data['so']->status);
        $this->assertTrue($data['can']['edit']);
        $this->assertTrue($data['can']['submit']);
        $this->assertFalse($data['can']['approve']);
        $this->assertCount(1, $data['items']);
        $this->assertStringStartsWith('SO-', $data['so']->so_no);
    }

    public function test_validation_rejects_zero_qty()
    {
        $this->actingAdmin(1, true);
        $sku = $this->makeSku('S1', 'ห่อ');
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(SalesOrderController::class)->store(\Illuminate\Http\Request::create('/x', 'POST', [
            'customer_name' => 'a', 'order_date' => now()->toDateString(), 'vat_mode' => 'none',
            'items' => [['materials_id' => $sku, 'qty' => 0, 'unit_price' => 5]],
        ]));
    }

    public function test_stubs_return_501()
    {
        foreach (['pdf', 'deliveryPdf'] as $m) {
            try {
                app(SalesOrderController::class)->$m(1);
                $this->fail('no abort');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(501, $e->getStatusCode());
            }
        }
    }

    /**
     * layout app_new พึ่งเมนู/route อื่นของระบบจริง (logout ฯลฯ) จึงสลับเป็น layout เปล่าที่แสดงทุก section
     * แล้วเรนเดอร์หน้า SO จริงทั้งหมด (blade compile + ตัวแปรครบ)
     */
    public function test_pages_render_with_stub_layout()
    {
        $dir = sys_get_temp_dir() . '/so_layout_' . uniqid();
        mkdir($dir . '/layouts/backend', 0777, true);
        file_put_contents($dir . '/layouts/backend/app_new.blade.php', "@yield('css')@yield('head_text')@yield('content')@yield('script')");
        app('view')->getFinder()->prependLocation($dir);
        config(['view.compiled' => $dir]);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);

        $this->actingAdmin(1, true);
        $sku = $this->makeSku('S1', 'ห่อ');
        $id = \App\Services\SalesOrderService::save([
            'customer_name' => 'ลูกค้า ก', 'order_date' => now()->toDateString(), 'vat_mode' => 'exclude', 'vat_rate' => 7,
            'items' => [['materials_id' => $sku, 'qty' => 2, 'unit_price' => 50]],
        ]);
        $so = DB::table('sales_orders')->where('id', $id)->value('so_no');
        $c = app(SalesOrderController::class);
        $this->assertStringContainsString($so, $c->show($id)->render());
        $this->assertStringContainsString('ลูกค้า ก', $c->edit($id)->render());
        $this->assertStringContainsString('สร้างใบสั่งขาย', $c->create()->render());
        $this->assertStringContainsString($so, $c->index(\Illuminate\Http\Request::create('/x'))->render());

        // อนุมัติแล้ว: ฟอร์มส่งของต้องแสดง
        DB::table('sales_orders')->where('id', $id)->update(['status' => 'approved']);
        $this->assertStringContainsString('deliver_form', $c->show($id)->render());
    }
}