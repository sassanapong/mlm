<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\AdminPermission;
use App\Services\PurchaseOrderService as PO;
use App\Services\SalesOrderService as SO;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesOrderController extends Controller
{
    /* ---------------- รายการ ---------------- */

    public function index(Request $request)
    {
        $q = DB::table('sales_orders')
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $kw = '%' . $request->q . '%';
                $q->where(function ($w) use ($kw) {
                    $w->where('so_no', 'like', $kw)->orWhere('customer_name', 'like', $kw);
                });
            })
            ->when($request->filled('date_start'), function ($q) use ($request) {
                $q->where('order_date', '>=', $request->date_start);
            })
            ->when($request->filled('date_end'), function ($q) use ($request) {
                $q->where('order_date', '<=', $request->date_end);
            });

        $sos = (clone $q)->orderByDesc('id')->paginate(30)->withQueryString();
        $counts = DB::table('sales_orders')->select('status', DB::raw('COUNT(*) c'))->groupBy('status')->pluck('c', 'status');

        return view('backend.sales_order.index', compact('sos', 'counts'));
    }

    /* ---------------- สร้าง / แก้ไข (ร่าง) ---------------- */

    public function create()
    {
        $so = (object) [
            'id' => null, 'so_no' => null, 'order_date' => now()->toDateString(), 'delivery_date' => null,
            'customer_name' => '', 'customer_address' => '', 'customer_tax_id' => '', 'customer_contact' => '',
            'customer_phone' => '', 'payment_term' => '', 'branch_id_fk' => null, 'warehouse_id_fk' => null,
            'discount' => 0, 'vat_mode' => 'exclude', 'vat_rate' => 7, 'note' => '', 'reject_note' => null,
        ];
        return view('backend.sales_order.form', $this->formData($so, collect()));
    }

    public function edit($id)
    {
        $so = DB::table('sales_orders')->where('id', $id)->first();
        abort_unless($so, 404);
        if ($so->status !== 'draft') {
            return redirect()->route('sales_orders_show', $id)->with('error', 'แก้ไขได้เฉพาะ SO สถานะร่าง');
        }
        $items = DB::table('sales_order_items')->where('sales_order_id', $id)->orderBy('id')->get();
        return view('backend.sales_order.form', $this->formData($so, $items));
    }

    protected function formData($so, $items): array
    {
        return [
            'so' => $so,
            'items' => $items,
            'branches' => DB::table('branchs')->where('status', 1)->whereNull('deleted_at')->get(['id', 'b_code', 'b_name']),
            'warehouses' => DB::table('warehouse')->where('status', 1)->whereNull('deleted_at')->get(['id', 'branch_id_fk', 'w_code', 'w_name']),
            'products' => SO::productOptions($items->pluck('product_id')->filter()->all()),
            'customers' => SO::customers(),
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        try {
            $id = SO::save($data);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        if ($request->input('action') === 'submit') {
            return $this->submit($id);
        }
        return redirect()->route('sales_orders_show', $id)->with('success', 'บันทึกร่างใบสั่งขายเรียบร้อย');
    }

    public function update(Request $request, $id)
    {
        $data = $this->validated($request);
        try {
            SO::save($data, (int) $id);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        if ($request->input('action') === 'submit') {
            return $this->submit($id);
        }
        return redirect()->route('sales_orders_show', $id)->with('success', 'บันทึกใบสั่งขายเรียบร้อย');
    }

    protected function validated(Request $request): array
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'order_date' => 'required|date',
            'delivery_date' => 'nullable|date',
            'customer_tax_id' => 'nullable|string|max:30',
            'customer_phone' => 'nullable|string|max:50',
            'customer_contact' => 'nullable|string|max:255',
            'payment_term' => 'nullable|string|max:100',
            'branch_id_fk' => 'nullable|integer',
            'warehouse_id_fk' => 'nullable|integer',
            'discount' => 'nullable|numeric|min:0',
            'vat_mode' => 'required|in:none,exclude,include',
            'vat_rate' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], [
            'customer_name.required' => 'กรุณากรอกชื่อลูกค้า',
            'order_date.required' => 'กรุณาระบุวันที่สั่งขาย',
            'items.required' => 'กรุณาเพิ่มรายการสินค้า',
            'items.*.product_id.required' => 'กรุณาเลือกสินค้าทุกรายการ',
            'items.*.qty.required' => 'กรุณาระบุจำนวนทุกรายการ',
            'items.*.qty.integer' => 'จำนวนต้องเป็นจำนวนเต็ม',
            'items.*.qty.min' => 'จำนวนต้องมากกว่า 0',
            'items.*.unit_price.required' => 'กรุณาระบุราคาทุกรายการ',
        ]);

        return $request->only([
            'customer_name', 'customer_address', 'customer_tax_id', 'customer_contact', 'customer_phone', 'payment_term',
            'order_date', 'delivery_date', 'branch_id_fk', 'warehouse_id_fk', 'discount', 'vat_mode', 'vat_rate', 'note', 'items',
        ]);
    }

    /* ---------------- ดูรายละเอียด ---------------- */

    public function show($id)
    {
        $so = DB::table('sales_orders')->where('id', $id)->first();
        abort_unless($so, 404);

        $items = DB::table('sales_order_items')->where('sales_order_id', $id)->orderBy('id')->get();
        $deliveries = DB::table('sales_order_deliveries')->where('sales_order_id', $id)->orderBy('id')->get();
        $deliveryItems = SO::deliveryLines($deliveries->pluck('id')->all());

        $userIds = array_filter([$so->created_by, $so->submitted_by, $so->approved_by, $so->rejected_by, $so->cancelled_by, $so->closed_by]);
        $userIds = array_merge($userIds, $deliveries->pluck('delivered_by')->all(), $deliveries->pluck('voided_by')->all());
        $users = DB::table('member')->whereIn('id', array_filter($userIds) ?: [0])->pluck('username', 'id');

        $branches = DB::table('branchs')->where('status', 1)->whereNull('deleted_at')->get(['id', 'b_code', 'b_name']);
        $warehouses = DB::table('warehouse')->where('status', 1)->whereNull('deleted_at')->get(['id', 'branch_id_fk', 'w_code', 'w_name']);
        $places = [
            'branch' => DB::table('branchs')->pluck('b_name', 'id'),
            'warehouse' => DB::table('warehouse')->get(['id', 'w_code', 'w_name'])->keyBy('id'),
        ];

        $me = PO::adminId();
        $deliverable = in_array($so->status, ['approved', 'partial'], true);
        $can = [
            'edit' => $so->status === 'draft' && AdminPermission::can('so.create'),
            'submit' => $so->status === 'draft' && AdminPermission::can('so.create'),
            'approve' => $so->status === 'pending' && AdminPermission::can('so.approve')
                && (AdminPermission::isSuper() || !in_array($me, [(int) $so->created_by, (int) $so->submitted_by], true)),
            'reject' => $so->status === 'pending' && AdminPermission::can('so.approve')
                && (AdminPermission::isSuper() || !in_array($me, [(int) $so->created_by, (int) $so->submitted_by], true)),
            'cancel' => in_array($so->status, ['draft', 'pending', 'approved'], true)
                && (AdminPermission::can('so.create') || AdminPermission::can('so.approve'))
                && !$items->where('delivered_qty', '>', 0)->count()
                && !$deliveries->where('status', '!=', 'void')->count(),
            'close' => $so->status === 'partial' && AdminPermission::can('so.approve'),
            'deliver' => $deliverable && AdminPermission::can('so.deliver'),
            'void' => $so->status !== 'closed' && AdminPermission::can('so.void'),
        ];
        $selfApprovalBlocked = $so->status === 'pending' && AdminPermission::can('so.approve') && !$can['approve'];

        return view('backend.sales_order.show', compact(
            'so', 'items', 'deliveries', 'deliveryItems', 'users', 'branches', 'warehouses', 'places', 'can', 'selfApprovalBlocked'
        ));
    }

    /* ---------------- เปลี่ยนสถานะ ---------------- */

    protected function act($id, callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (RuntimeException $e) {
            return redirect()->route('sales_orders_show', $id)->with('error', $e->getMessage());
        }
        return redirect()->route('sales_orders_show', $id)->with('success', $ok);
    }

    public function submit($id)
    {
        return $this->act($id, function () use ($id) {
            SO::submit((int) $id);
        }, 'ส่งอนุมัติเรียบร้อย');
    }

    public function approve($id)
    {
        return $this->act($id, function () use ($id) {
            SO::approve((int) $id);
        }, 'อนุมัติใบสั่งขายเรียบร้อย');
    }

    public function reject(Request $request, $id)
    {
        $request->validate(['reject_note' => 'required|string|max:1000'], ['reject_note.required' => 'กรุณาระบุเหตุผลที่ตีกลับ']);
        return $this->act($id, function () use ($id, $request) {
            SO::reject((int) $id, $request->reject_note);
        }, 'ตีกลับเป็นร่างเรียบร้อย');
    }

    public function cancel(Request $request, $id)
    {
        $request->validate(['cancel_note' => 'required|string|max:1000'], ['cancel_note.required' => 'กรุณาระบุเหตุผลที่ยกเลิก']);
        return $this->act($id, function () use ($id, $request) {
            SO::cancel((int) $id, $request->cancel_note);
        }, 'ยกเลิกใบสั่งขายเรียบร้อย');
    }

    public function close(Request $request, $id)
    {
        $request->validate(['close_note' => 'required|string|max:1000'], ['close_note.required' => 'กรุณาระบุเหตุผลที่ปิดใบ']);
        return $this->act($id, function () use ($id, $request) {
            SO::close((int) $id, $request->close_note);
        }, 'ปิดใบสั่งขายเรียบร้อย');
    }

    public function deliver(Request $request, $id)
    {
        $request->validate([
            'delivered_date' => 'required|date',
            'branch_id_fk' => 'required|integer',
            'warehouse_id_fk' => 'required|integer',
            'lines' => 'required|array',
            'lines.*' => 'nullable|integer|min:0',
        ], [
            'branch_id_fk.required' => 'กรุณาเลือกสาขา',
            'warehouse_id_fk.required' => 'กรุณาเลือกคลัง',
            'lines.*.integer' => 'จำนวนส่งต้องเป็นจำนวนเต็ม',
            'lines.*.min' => 'จำนวนส่งต้องไม่ติดลบ',
        ]);

        $deliveryNo = null;
        $res = $this->act($id, function () use ($id, $request, &$deliveryNo) {
            $deliveryNo = SO::deliver(
                (int) $id,
                $request->only(['delivered_date', 'branch_id_fk', 'warehouse_id_fk', 'ship_to', 'note']),
                array_map('intval', array_filter((array) $request->lines, 'is_numeric'))
            );
        }, 'ส่งของเรียบร้อย');
        return $deliveryNo ? $res->with('success', 'ส่งของเรียบร้อย เลขที่ ' . $deliveryNo) : $res;
    }

    public function voidDelivery(Request $request, $id)
    {
        $request->validate(['void_note' => 'required|string|max:1000'], ['void_note.required' => 'กรุณาระบุเหตุผลที่ยกเลิกใบส่งของ']);
        $soId = DB::table('sales_order_deliveries')->where('id', $id)->value('sales_order_id');
        abort_unless($soId, 404);
        return $this->act($soId, function () use ($id, $request) {
            SO::voidDelivery((int) $id, $request->void_note);
        }, 'ยกเลิกใบส่งของและคืนสต็อกเรียบร้อย');
    }

    /* ---------------- ข้อมูลสินค้า (set) ---------------- */

    /**
     * ราคาขายล่าสุด / ราคาตั้งในเมนูสินค้า / จำนวน set ที่ทำได้ (รวมทุกคลัง และในคลังที่ระบุ)
     * product_id = จากฟอร์ม SO (ส่วนประกอบปัจจุบัน), item_id = บรรทัดใน SO (ส่วนประกอบที่บันทึกไว้ในใบ ใช้ตอนส่งของ)
     */
    public function sku(Request $request)
    {
        $request->validate([
            'product_id' => 'required_without:item_id|integer',
            'item_id' => 'required_without:product_id|integer',
            'warehouse_id' => 'nullable|integer',
            'date' => 'nullable|date',
        ]);
        $date = $request->filled('date') ? $request->date : now()->toDateString();

        $product = null;
        if ($request->filled('item_id')) {
            $item = DB::table('sales_order_items')->where('id', (int) $request->item_id)->first();
            abort_unless($item, 404);
            $parts = SO::itemParts($item);
            $unit = $item->unit_name;
        } else {
            $pid = (int) $request->product_id;
            $product = SO::products([$pid])->first();
            abort_unless($product, 404);
            $parts = SO::partsOf(SO::setComponents([$pid])[$pid] ?? []);
            $unit = $product->unit_name;
        }

        $mids = array_values(array_unique(array_column($parts, 'materials_id')));
        $available = null;
        if ($request->filled('warehouse_id')) {
            $stock = [];
            foreach ($mids as $mid) {
                $stock[$mid] = StockService::available($mid, (int) $request->warehouse_id, $date);
            }
            $available = SO::setsFrom($parts, $stock);
        }

        return response()->json([
            'last_price' => $product ? SO::lastPrice((int) $product->id) : null,
            'selling_price' => $product && $product->selling_price !== null ? (float) $product->selling_price : null,
            'on_hand' => SO::setsFrom($parts, StockService::onHand($mids)),
            'available' => $available,
            'unit_name' => $unit,
        ]);
    }

    /* ---------------- PDF / รายงาน ---------------- */
    public function pdf($id)
    {
        $so = DB::table('sales_orders')->where('id', $id)->first();
        abort_unless($so, 404);
        $items = DB::table('sales_order_items')->where('sales_order_id', $id)->orderBy('id')->get();
        $users = DB::table('member')->whereIn('id', array_filter([$so->created_by, $so->approved_by]) ?: [0])->get(['id', 'username', 'name', 'last_name'])->keyBy('id');
        $warehouse = $so->warehouse_id_fk ? DB::table('warehouse')->where('id', $so->warehouse_id_fk)->first() : null;
        $company = PO::company();

        $pdf = \PDF::loadView('backend.sales_order.pdf', compact('so', 'items', 'users', 'warehouse', 'company'), [], [
            'title' => 'ใบสั่งขาย ' . $so->so_no,
            'margin_top' => 10,
            'margin_bottom' => 12,
        ]);
        return $pdf->stream($so->so_no . '.pdf');
    }

    /** $id = id ของใบส่งของ (DO) */
    public function deliveryPdf($id)
    {
        $do = DB::table('sales_order_deliveries')->where('id', $id)->first();
        abort_unless($do, 404);
        $so = DB::table('sales_orders')->where('id', $do->sales_order_id)->first();
        abort_unless($so, 404);
        $lines = SO::deliveryLines([(int) $id])[(int) $id] ?? [];
        $users = DB::table('member')->whereIn('id', array_filter([$do->delivered_by]) ?: [0])->get(['id', 'username', 'name', 'last_name'])->keyBy('id');
        $warehouse = $do->warehouse_id_fk ? DB::table('warehouse')->where('id', $do->warehouse_id_fk)->first() : null;
        $company = PO::company();

        $pdf = \PDF::loadView('backend.sales_order.delivery_pdf', compact('do', 'so', 'lines', 'users', 'warehouse', 'company'), [], [
            'title' => 'ใบส่งของ ' . $do->delivery_no,
            'margin_top' => 10,
            'margin_bottom' => 12,
        ]);
        return $pdf->stream($do->delivery_no . '.pdf');
    }

    protected function reportFilters(Request $request): array
    {
        return [
            'date_from' => $request->input('date_from') ?: now()->startOfMonth()->toDateString(),
            'date_to' => $request->input('date_to') ?: now()->toDateString(),
            'status' => (string) $request->input('status', ''),
            'customer' => (string) $request->input('customer', ''),
        ];
    }

    public function report(Request $request)
    {
        $filters = $this->reportFilters($request);
        $report = SO::report($filters);
        return view('backend.sales_order.report', compact('filters', 'report'));
    }

    public function reportExcel(Request $request)
    {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SalesOrderReportExport($this->reportFilters($request)),
            'sales-order-report-' . now()->format('Ymd') . '.xlsx'
        );
    }
}
