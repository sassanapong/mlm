<?php

namespace Tests\Feature\SalesOrder;

use App\Http\Controllers\Backend\StockSummaryController;
use Illuminate\Support\Facades\DB;
use Tests\Support\SalesOrderTestSchema;
use Tests\TestCase;

class StockSummarySoldTest extends TestCase
{
    use SalesOrderTestSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSalesOrderSchema();
    }

    protected function move(int $sku, string $refTable, int $inOut, int $amt, string $date = null): void
    {
        DB::table('db_stock_movement')->insert([
            'ref_table' => $refTable,
            'ref_table_id' => 1,
            'materials_id_fk' => $sku,
            'in_out' => $inOut,
            'amt' => $amt,
            'doc_date' => ($date ?? now()->toDateString()) . ' 10:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function soldQty(array $ids, string $from, string $to): array
    {
        $m = new \ReflectionMethod(StockSummaryController::class, 'soldQty');
        $m->setAccessible(true);
        return $m->invoke(null, $ids, $from, $to);
    }

    public function test_sold_includes_sales_orders_net_of_void()
    {
        $sku = $this->makeSku('SKU-S');
        $today = now()->toDateString();
        $this->move($sku, 'db_orders', 2, 5);
        $this->move($sku, 'sales_orders', 2, 4);
        $this->move($sku, 'sales_orders', 1, 1);

        $sold = $this->soldQty([$sku], $today, $today);

        $this->assertSame([$sku => 8], $sold);
        $this->assertIsInt($sold[$sku]);
    }

    public function test_sold_ignores_other_ref_tables_and_dates_outside_range()
    {
        $sku = $this->makeSku('SKU-T');
        $today = now()->toDateString();
        $this->move($sku, 'db_orders', 2, 3);
        $this->move($sku, 'stock_adjust', 2, 50);
        $this->move($sku, 'sales_orders', 2, 7, now()->subDays(40)->toDateString());

        $this->assertSame([$sku => 3], $this->soldQty([$sku], $today, $today));
    }

    public function test_sold_with_empty_ids_returns_empty()
    {
        $this->assertSame([], $this->soldQty([], now()->toDateString(), now()->toDateString()));
    }
}
