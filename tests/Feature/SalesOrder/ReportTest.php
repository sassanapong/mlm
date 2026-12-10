<?php

namespace Tests\Feature\SalesOrder;

use App\Exports\SalesOrderReportExport;
use App\Services\SalesOrderService;
use Illuminate\Support\Facades\DB;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use SalesOrderTestSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
        $this->actingAdmin(1);
    }

    /** $lines = [[sku, qty, price, deliveredQty]] */
    protected function so(array $lines, string $status, array $over = []): int
    {
        $id = SalesOrderService::save($over + [
            'customer_name' => 'ลูกค้า ก',
            'discount' => 0,
            'vat_mode' => 'none',
            'items' => array_map(fn ($l) => ['materials_id' => $l[0], 'qty' => $l[1], 'unit_price' => $l[2]], $lines),
        ]);
        DB::table('sales_orders')->where('id', $id)->update(['status' => $status]);
        $ids = DB::table('sales_order_items')->where('sales_order_id', $id)->orderBy('id')->pluck('id')->all();
        foreach ($lines as $i => $l) {
            DB::table('sales_order_items')->where('id', $ids[$i])->update(['delivered_qty' => $l[3] ?? 0]);
        }
        return $id;
    }

    public function test_cards_prorate_discount_and_vat()
    {
        $a = $this->makeSku('A');
        $b = $this->makeSku('B');
        $this->so([[$a, 5, 100, 5], [$b, 10, 50, 0]], 'partial', ['discount' => 100, 'vat_mode' => 'exclude', 'vat_rate' => 7]);
        $r = SalesOrderService::report([]);
        $this->assertSame(1, $r['cards']['count']);
        $this->assertSame(963.0, $r['cards']['sales']);
        $this->assertSame(481.5, $r['cards']['delivered_value']);
        $this->assertSame(481.5, $r['cards']['outstanding_value']);
        $this->assertSame(481.5, $r['by_customer'][0]['outstanding_value']);
        $this->assertCount(2, $r['by_sku']);
        $this->assertCount(1, $r['outstanding']);
        $this->assertSame(963.0, $r['outstanding'][0]['total']);
    }

    public function test_closed_counts_only_delivered()
    {
        $a = $this->makeSku('A');
        $this->so([[$a, 10, 10, 4]], 'closed');
        $r = SalesOrderService::report([]);
        $this->assertSame(40.0, $r['cards']['sales']);
        $this->assertSame(40.0, $r['cards']['delivered_value']);
        $this->assertSame(0.0, $r['cards']['outstanding_value']);
        $this->assertSame([], $r['outstanding']);
        $this->assertSame(0, $r['by_sku'][0]['outstanding_qty']);
    }

    public function test_draft_pending_cancelled_excluded()
    {
        $a = $this->makeSku('A');
        $this->so([[$a, 1, 10]], 'draft');
        $this->so([[$a, 1, 10]], 'pending');
        $this->so([[$a, 1, 10]], 'cancelled');
        $r = SalesOrderService::report([]);
        $this->assertSame(1, $r['cards']['pending_count']);
        $this->assertSame(0, $r['cards']['count']);
        $this->assertSame(0.0, $r['cards']['sales']);
        $this->assertSame([], $r['by_customer']);
        $this->assertSame(1, SalesOrderService::report(['status' => 'draft'])['cards']['pending_count']);
    }

    public function test_zero_subtotal_no_division_error()
    {
        $a = $this->makeSku('A');
        $this->so([[$a, 3, 0, 1]], 'partial');
        $r = SalesOrderService::report([]);
        $this->assertSame(1, $r['cards']['count']);
        $this->assertSame(0.0, $r['cards']['delivered_value']);
        $this->assertSame(0.0, $r['cards']['outstanding_value']);
    }

    public function test_filters_and_sorting()
    {
        $a = $this->makeSku('A');
        $this->so([[$a, 1, 10]], 'approved', ['customer_name' => 'บริษัท X', 'order_date' => '2026-12-01', 'delivery_date' => '2026-12-20']);
        $this->so([[$a, 1, 40]], 'approved', ['customer_name' => 'บริษัท Y', 'order_date' => '2026-12-05']);
        $this->so([[$a, 1, 20]], 'delivered', ['customer_name' => 'บริษัท X', 'order_date' => '2026-12-06']);
        $r = SalesOrderService::report([]);
        $this->assertSame('บริษัท Y', $r['by_customer'][0]['customer_name']);
        $this->assertNull($r['outstanding'][1]['delivery_date']);
        $this->assertSame(2, SalesOrderService::report(['customer' => 'X'])['cards']['count']);
        $this->assertSame(1, SalesOrderService::report(['date_from' => '2026-12-02', 'date_to' => '2026-12-05'])['cards']['count']);
        $this->assertSame(1, SalesOrderService::report(['status' => 'delivered'])['cards']['count']);
    }

    public function test_export_has_three_sheets()
    {
        $a = $this->makeSku('A');
        $this->so([[$a, 1, 10]], 'approved');
        $sheets = (new SalesOrderReportExport([]))->sheets();
        $this->assertCount(3, $sheets);
        $this->assertSame(['ตามลูกค้า', 'ตามสินค้า', 'ใบค้างส่ง'], array_map(fn ($s) => $s->title(), $sheets));
        $this->assertCount(1, $sheets[2]->array());
    }
}
