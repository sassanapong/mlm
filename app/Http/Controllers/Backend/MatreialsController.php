<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Matreials;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * วัตถุดิบ / SKU — ข้อมูลหลักของสินค้าที่นับสต็อก
 * ฟอร์มสินค้า (จัดการ Stock) และใบสั่งซื้อ (PO) เลือกจากรายการนี้
 */
class MatreialsController extends Controller
{

    public function index()
    {
        $materials = Matreials::whereNull('deleted_at')->orderByRaw('sku_code IS NULL, sku_code')->orderBy('materials_name')->get();
        $onHand = StockService::onHand($materials->pluck('id')->all());
        $sellable = StockService::sellable($materials->pluck('id')->all());
        $usedIn = DB::table('product_materals')->whereNull('deleted_at')
            ->select('matreials_id', DB::raw('COUNT(DISTINCT product_id) c'))->groupBy('matreials_id')->pluck('c', 'matreials_id');

        return view('backend.materials.index')
            ->with('materials', $materials)
            ->with('onHand', $onHand)
            ->with('sellable', $sellable)
            ->with('usedIn', $usedIn);
    }

    protected function rules(Request $request, $ignoreId = null): array
    {
        return [
            'materials_name' => ['required', 'max:255', Rule::unique('matreials', 'materials_name')->ignore($ignoreId)->whereNull('deleted_at')],
            'sku_code' => ['nullable', 'max:50', Rule::unique('matreials', 'sku_code')->ignore($ignoreId)->whereNull('deleted_at')],
            'barcode' => ['nullable', 'max:100'],
            'unit_name' => ['nullable', 'max:50'],
            'alert_qty' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'in:0,1'],
        ];
    }

    protected function messages(): array
    {
        return [
            'materials_name.required' => 'กรุณากรอกชื่อวัตถุดิบ',
            'materials_name.unique' => 'ชื่อวัตถุดิบนี้มีในระบบแล้ว',
            'sku_code.unique' => 'รหัส SKU นี้มีในระบบแล้ว',
            'status.required' => 'กรุณาเลือกสถานะ',
        ];
    }

    protected function payload(Request $request): array
    {
        return [
            'materials_name' => trim($request->materials_name),
            'sku_code' => trim((string) $request->sku_code) !== '' ? trim($request->sku_code) : null,
            'barcode' => trim((string) $request->barcode) ?: null,
            'unit_name' => trim((string) $request->unit_name) ?: null,
            'alert_qty' => (int) $request->alert_qty,
            'status' => $request->status,
        ];
    }

    public function store_materials(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules($request), $this->messages());

        if (!$validator->fails()) {
            $query = Matreials::create($this->payload($request));
            if ($query) {
                return response()->json(['status' => 'success', 'id' => $query->id], 200);
            }
        }
        return response()->json(['error' => $validator->errors()]);
    }


    public function get_materials(Request $request)
    {

        $query = Matreials::where('id', $request->id)->first();


        return response()->json($query);
    }


    public function update_materials(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules($request, $request->materials_id), $this->messages());

        if (!$validator->fails()) {
            Matreials::where('id', $request->materials_id)->update($this->payload($request));
            return response()->json(['status' => 'success'], 200);
        }
        return response()->json(['error' => $validator->errors()]);
    }
}
