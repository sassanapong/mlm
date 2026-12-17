<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** สรุปสต็อกตาม SKU: คงเหลือ / จองไว้ / ใกล้หมด / หมด / ตัดขายในช่วงวันที่ / ใช้ในสินค้าไหน */
class StockSummaryController extends Controller
{
    public function index(Request $request)
    {
        $dateStart = $request->input('date_start', now()->subDays(29)->toDateString());
        $dateEnd = $request->input('date_end', now()->toDateString());

        $items = DB::table('matreials')
            ->whereNull('deleted_at')
            ->when($request->filled('q'), function ($q) use ($request) {
                $kw = '%' . $request->q . '%';
                $q->where(function ($w) use ($kw) {
                    $w->where('sku_code', 'like', $kw)->orWhere('materials_name', 'like', $kw)->orWhere('barcode', 'like', $kw);
                });
            })
            ->orderByRaw('sku_code IS NULL, sku_code')
            ->orderBy('materials_name')
            ->get();

        $ids = $items->pluck('id')->all();
        $onHand = StockService::onHand($ids);
        $reserved = StockService::reserved($ids);

        // ยอดตัดขาย (ออก) - คืน (เข้า) จากบิล/ใบขาย SO ในช่วงวันที่
        $sold = self::soldQty($ids, $dateStart, $dateEnd);

        $usedIn = DB::table('product_materals as pm')
            ->join('products_details as d', function ($j) {
                $j->on('d.product_id_fk', '=', 'pm.product_id')->where('d.lang_id', 1);
            })
            ->join('products as p', 'p.id', '=', 'pm.product_id')
            ->whereIn('pm.matreials_id', $ids ?: [0])
            ->whereNull('pm.deleted_at')
            ->get(['pm.matreials_id', 'pm.matreials_count', 'd.product_name', 'p.stock_auto_deduct'])
            ->groupBy('matreials_id');

        $rows = $items->map(function ($m) use ($onHand, $reserved, $sold, $usedIn) {
            $qty = $onHand[$m->id] ?? 0;
            return (object) [
                'id' => $m->id,
                'sku_code' => $m->sku_code,
                'name' => $m->materials_name,
                'barcode' => $m->barcode,
                'unit_name' => $m->unit_name,
                'alert_qty' => (int) $m->alert_qty,
                'on_hand' => $qty,
                'reserved' => $reserved[$m->id],
                'state' => StockService::state($qty - $reserved[$m->id]['total'], (int) $m->alert_qty),
                'sold' => (int) ($sold[$m->id] ?? 0),
                'used_in' => $usedIn[$m->id] ?? collect(),
            ];
        });

        if ($request->filled('state')) {
            $rows = $rows->where('state', $request->state)->values();
        }

        $totals = [
            'sku' => $rows->count(),
            'low' => $rows->where('state', 'low')->count(),
            'out' => $rows->where('state', 'out')->count(),
            'sold' => $rows->sum('sold'),
        ];

        return view('backend.stock.summary.index', compact('rows', 'totals', 'dateStart', 'dateEnd'));
    }

    /** [materials_id => qty] ตัดขาย (ออก) - คืน (เข้า) จากบิลและใบขาย SO ในช่วงวันที่ */
    protected static function soldQty(array $ids, string $dateStart, string $dateEnd): array
    {
        $sold = DB::table('db_stock_movement')
            ->whereIn('materials_id_fk', $ids ?: [0])
            ->whereIn('ref_table', ['db_orders', 'sales_orders'])
            ->whereBetween('doc_date', [$dateStart . ' 00:00:00', $dateEnd . ' 23:59:59'])
            ->groupBy('materials_id_fk')
            ->select('materials_id_fk', DB::raw('SUM(CASE WHEN in_out = 2 THEN amt ELSE -amt END) as qty'))
            ->pluck('qty', 'materials_id_fk');

        return array_map('intval', $sold->all());
    }
}
