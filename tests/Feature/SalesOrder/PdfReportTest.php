<?php

namespace Tests\Feature\SalesOrder;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class PdfReportTest extends TestCase
{
    use SalesOrderTestSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        if (!Route::has('sales_orders')) {
            Route::namespace('App\Http\Controllers')->group(base_path('routes/web-backend.php'));
        }
        app('router')->getRoutes()->refreshNameLookups();
        app('url')->setRoutes(app('router')->getRoutes());
    }

    public function test_delivery_pdf_has_no_prices()
    {
        $so = (object) ['so_no' => 'SO-202612-0001', 'customer_name' => 'ลูกค้า ก', 'customer_address' => 'ที่อยู่', 'customer_contact' => null, 'customer_phone' => null];
        $do = (object) ['delivery_no' => 'DO-202612-0001', 'status' => 'void', 'void_note' => 'ส่งผิดที่', 'ship_to' => 'ที่อยู่ส่ง', 'note' => null,
            'delivered_date' => '2026-12-10', 'delivered_by' => 1];
        $lines = [
            ['sku_code' => 'P1', 'name' => 'ชุดกาแฟ', 'unit_name' => 'ชุด', 'qty' => 2, 'is_set' => true, 'unit_price' => '123.45', 'parts' => [
                ['sku_code' => 'S1', 'name' => 'สินค้า 1', 'unit_name' => 'ห่อ', 'qty' => 4,
                    'lots' => [['stock_id' => 1, 'lot_number' => 'LOT-XYZ', 'lot_expired_date' => '2027-01-31', 'amt' => 4]]],
            ]],
            ['sku_code' => 'S2', 'name' => 'สินค้าเก่า', 'unit_name' => 'ห่อ', 'qty' => 1, 'is_set' => false, 'amount' => '617.25', 'parts' => [
                ['sku_code' => 'S2', 'name' => 'สินค้าเก่า', 'unit_name' => 'ห่อ', 'qty' => 1,
                    'lots' => [['stock_id' => 2, 'lot_number' => 'LOT-OLD', 'lot_expired_date' => null, 'amt' => 1]]],
            ]],
        ];
        $html = view('backend.sales_order.delivery_pdf', [
            'do' => $do, 'so' => $so, 'lines' => $lines, 'users' => collect(), 'warehouse' => null,
            'company' => ['name' => 'บริษัท', 'address' => '', 'tax_id' => '', 'phone' => ''],
        ])->render();

        $this->assertStringContainsString('LOT-XYZ', $html);
        $this->assertStringContainsString('ชุดกาแฟ', $html);
        $this->assertStringContainsString('LOT-OLD', $html);
        $this->assertStringContainsString('DELIVERY ORDER', $html);
        $this->assertStringContainsString('ยกเลิก', $html);
        $this->assertStringContainsString('ส่งผิดที่', $html);
        $this->assertStringNotContainsString('123.45', $html);
        $this->assertStringNotContainsString('617.25', $html);
    }

    public function test_pdf_routes_404_when_missing()
    {
        $this->actingAdmin(1, true);
        foreach (['sales_orders_pdf', 'sales_orders_delivery_pdf'] as $r) {
            $this->get(route($r, 999))->assertStatus(404);
        }
    }

    public function test_report_excel_downloads()
    {
        Excel::fake();
        $this->actingAdmin(1, true);
        $this->get(route('sales_orders_report_excel', ['date_from' => '2026-12-01']));
        Excel::assertDownloaded('sales-order-report-' . now()->format('Ymd') . '.xlsx');
    }

    public function test_report_page_renders()
    {
        $dir = sys_get_temp_dir() . '/so_layout_' . uniqid();
        mkdir($dir . '/layouts/backend', 0777, true);
        file_put_contents($dir . '/layouts/backend/app_new.blade.php', "@yield('css')@yield('head_text')@yield('content')@yield('script')");
        view()->getFinder()->prependLocation($dir);
        $html = view('backend.sales_order.report', [
            'filters' => ['date_from' => '2026-12-01', 'date_to' => '2026-12-10', 'status' => '', 'customer' => ''],
            'report' => \App\Services\SalesOrderService::report(['date_from' => '2026-12-01', 'date_to' => '2026-12-10']),
        ])->render();
        $this->assertStringContainsString('Export Excel', $html);
    }

    public function test_so_and_do_pdfs_stream_real_pdf()
    {
        if (headers_sent()) {
            $this->markTestSkipped('mPDF stream() ต้องรันด้วย --stderr');
        }
        $this->actingAdmin(1, true);
        $sku = $this->makeSku('S1', 'ห่อ');
        $now = now();
        $soId = DB::table('sales_orders')->insertGetId(['so_no' => 'SO-202612-0001', 'status' => 'approved', 'order_date' => '2026-12-10',
            'customer_name' => 'ลูกค้า ก', 'subtotal' => 100, 'total' => 107, 'vat_amount' => 7, 'created_at' => $now, 'updated_at' => $now]);
        $itemId = DB::table('sales_order_items')->insertGetId(['sales_order_id' => $soId, 'materials_id' => $sku, 'sku_code' => 'S1', 'name' => 'สินค้า',
            'unit_name' => 'ห่อ', 'qty' => 2, 'unit_price' => 50, 'amount' => 100, 'created_at' => $now, 'updated_at' => $now]);
        $doId = DB::table('sales_order_deliveries')->insertGetId(['delivery_no' => 'DO-202612-0001', 'sales_order_id' => $soId,
            'delivered_date' => '2026-12-10', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('sales_order_delivery_items')->insert(['delivery_id' => $doId, 'sales_order_item_id' => $itemId, 'materials_id' => $sku, 'qty' => 2,
            'detail' => json_encode([['lot_number' => 'L1', 'lot_expired_date' => null, 'amt' => 2]]), 'created_at' => $now, 'updated_at' => $now]);

        // mPDF stream() เขียน output ตรง ๆ ใน phpunit ไม่ได้ จึงเรียก controller แล้วดักด้วย ob
        foreach ([['pdf', $soId], ['deliveryPdf', $doId]] as [$m, $id]) {
            ob_start();
            try {
                app(\App\Http\Controllers\Backend\SalesOrderController::class)->$m($id);
            } finally {
                $out = ob_get_clean();
            }
            $this->assertStringStartsWith('%PDF', $out);
        }
    }
}
