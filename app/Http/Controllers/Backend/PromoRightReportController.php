<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\PromoRightService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use DataTables;

class PromoRightReportController extends Controller
{
    private const FILTERS = ['status', 'user_name', 'product_id', 's_date', 'e_date'];

    public function index()
    {
        $products = DB::table('promo_rights as r')
            ->leftJoin('products_details as d', function ($j) {
                $j->on('d.product_id_fk', '=', 'r.product_id')->where('d.lang_id', 1);
            })
            ->groupBy('r.product_id', 'd.product_name')
            ->select('r.product_id', 'd.product_name')
            ->get();

        return view('backend.promo_right_report.index', compact('products'));
    }

    public function datable(Request $request)
    {
        $f = $request->only(self::FILTERS);
        $text = ['held' => 'ถืออยู่', 'used' => 'ใช้แล้ว', 'expired' => 'หมดอายุ'];

        return Datatables::of(PromoRightService::adminReport($f)->orderByDesc('r.id'))
            ->with('summary', PromoRightService::adminSummary($f))
            ->editColumn('product_name', function ($r) {
                return $r->product_name ?: ('#' . $r->product_id);
            })
            ->addColumn('status_text', function ($r) use ($text) {
                $cls = ['held' => 'text-primary', 'used' => 'text-success', 'expired' => 'text-danger'][$r->eff_status] ?? '';
                $label = $text[$r->eff_status] ?? $r->eff_status;
                // ใช้ให้ตัวเอง = รับ PV เข้าบัญชีตัวเอง (ใช้ให้ลูกทีมจะเป็นรหัสอื่นเสมอ)
                if ($r->eff_status === 'used' && $r->used_for_user_name === $r->owner_user_name) {
                    $label = 'รับเป็น PV';
                }
                return '<span class="' . $cls . '">' . e($label) . '</span>';
            })
            ->editColumn('used_for_user_name', function ($r) {
                return $r->used_for_user_name ?: '-';
            })
            ->editColumn('used_code_order', function ($r) {
                return $r->used_code_order ?: '-';
            })
            ->editColumn('used_at', function ($r) {
                return $r->used_at ?: '-';
            })
            ->rawColumns(['status_text'])
            ->make(true);
    }
}
