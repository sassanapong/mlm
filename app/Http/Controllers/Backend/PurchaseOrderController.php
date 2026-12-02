<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\AdminPermission;
use App\Services\PurchaseOrderService as PO;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDF;
use RuntimeException;

class PurchaseOrderController extends Controller
{
    /* ---------------- รายการ ---------------- */

    public function index(Request $request)
    {
        $q = DB::table('purchase_orders')
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $kw = '%' . $request->q . '%';
                $q->where(function ($w) use ($kw) {
                    $w->where('po_no', 'like', $kw)->orWhere('supplier_name', 'like', $kw);
                });
            })
            ->when($request->filled('date_start'), function ($q) use ($request) {
                $q->where('order_date', '>=', $request->date_start);
            })
            ->when($request->filled('date_end'), function ($q) use ($request) {
                $q->where('order_date', '<=', $request->date_end);
            });

        $pos = (clone $q)->orderByDesc('id')->paginate(30)->withQueryString();
        $counts = DB::table('purchase_orders')->select('status', DB::raw('COUNT(*) c'))->groupBy('status')->pluck('c', 'status');

        return view('backend.purchase_order.index', compact('pos', 'counts'));
    }

    /* ---------------- สร้าง / แก้ไข (ร่าง) ---------------- */

    public function create()
    {
        $po = (object) [
            'id' => null, 'po_no' => null, 'order_date' => now()->toDateString(), 'expected_date' => null,
            'supplier_name' => '', 'supplier_address' => '', 'supplier_tax_id' => '', 'supplier_contact' => '',
            'supplier_phone' => '', 'payment_term' => '', 'branch_id_fk' => null, 'warehouse_id_fk' => null,
            'discount' => 0, 'vat_mode' => 'exclude', 'vat_rate' => 7, 'note' => '', 'reject_note' => null,
        ];
        return view('backend.purchase_order.form', $this->formData($po, collect()));
    }

    public function edit($id)
    {
        $po = DB::table('purchase_orders')->where('id', $id)->first();
        abort_unless($po, 404);
        if ($po->status !== 'draft') {
            return redirect()->route('purchase_orders_show', $id)->with('error', 'แก้ไขได้เฉพาะ PO สถานะร่าง');
        }
        $items = DB::table('purchase_order_items')->where('purchase_order_id', $id)->orderBy('id')->get();
        return view('backend.purchase_order.form', $this->formData($po, $items));
    }

    protected function formData($po, $items): array
    {
        return [
            'po' => $po,
            'items' => $items,
            'branches' => DB::table('branchs')->where('status', 1)->whereNull('deleted_at')->get(['id', 'b_code', 'b_name']),
            'warehouses' => DB::table('warehouse')->where('status', 1)->whereNull('deleted_at')->get(['id', 'branch_id_fk', 'w_code', 'w_name']),
            'skus' => DB::table('matreials')->whereNull('deleted_at')->whereNotNull('sku_code')->orderBy('sku_code')->get(['sku_code', 'materials_name', 'unit_name']),
            'suppliers' => DB::table('purchase_orders')->select('supplier_name')->distinct()->orderBy('supplier_name')->limit(200)->pluck('supplier_name'),
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        try {
            $id = PO::save($data);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        if ($request->input('action') === 'submit') {
            return $this->submit($id);
        }
        return redirect()->route('purchase_orders_show', $id)->with('success', 'บันทึกร่างใบสั่งซื้อเรียบร้อย');
    }

    public function update(Request $request, $id)
    {
        $data = $this->validated($request);
        try {
            PO::save($data, (int) $id);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        if ($request->input('action') === 'submit') {
            return $this->submit($id);
        }
        return redirect()->route('purchase_orders_show', $id)->with('success', 'บันทึกใบสั่งซื้อเรียบร้อย');
    }

    protected function validated(Request $request): array
    {
        $request->validate([
            'supplier_name' => 'required|string|max:255',
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date',
            'supplier_tax_id' => 'nullable|string|max:30',
            'supplier_phone' => 'nullable|string|max:50',
            'supplier_contact' => 'nullable|string|max:255',
            'payment_term' => 'nullable|string|max:100',
            'branch_id_fk' => 'nullable|integer',
            'warehouse_id_fk' => 'nullable|integer',
            'discount' => 'nullable|numeric|min:0',
            'vat_mode' => 'required|in:none,exclude,include',
            'vat_rate' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ], [
            'supplier_name.required' => 'กรุณากรอกชื่อผู้ขาย',
            'order_date.required' => 'กรุณาระบุวันที่สั่งซื้อ',
            'items.required' => 'กรุณาเพิ่มรายการสินค้า',
        ]);

        return $request->only([
            'supplier_name', 'supplier_address', 'supplier_tax_id', 'supplier_contact', 'supplier_phone', 'payment_term',
            'order_date', 'expected_date', 'branch_id_fk', 'warehouse_id_fk', 'discount', 'vat_mode', 'vat_rate', 'note', 'items',
        ]);
    }

    /* ---------------- ดูรายละเอียด ---------------- */

    public function show($id)
    {
        $po = DB::table('purchase_orders')->where('id', $id)->first();
        abort_unless($po, 404);

        $items = DB::table('purchase_order_items')->where('purchase_order_id', $id)->orderBy('id')->get();
        $receipts = DB::table('purchase_order_receipts')->where('purchase_order_id', $id)->orderBy('id')->get();
        $receiptItems = DB::table('purchase_order_receipt_items as ri')
            ->join('purchase_order_items as i', 'i.id', '=', 'ri.purchase_order_item_id')
            ->whereIn('ri.receipt_id', $receipts->pluck('id')->all() ?: [0])
            ->get(['ri.*', 'i.name', 'i.sku_code', 'i.unit_name'])
            ->groupBy('receipt_id');

        $userIds = array_filter([$po->created_by, $po->submitted_by, $po->approved_by, $po->rejected_by, $po->cancelled_by]);
        $userIds = array_merge($userIds, $receipts->pluck('received_by')->all());
        $users = DB::table('member')->whereIn('id', $userIds ?: [0])->pluck('username', 'id');

        $branches = DB::table('branchs')->where('status', 1)->whereNull('deleted_at')->get(['id', 'b_code', 'b_name']);
        $warehouses = DB::table('warehouse')->where('status', 1)->whereNull('deleted_at')->get(['id', 'branch_id_fk', 'w_code', 'w_name']);
        $places = [
            'branch' => DB::table('branchs')->pluck('b_name', 'id'),
            'warehouse' => DB::table('warehouse')->get(['id', 'w_code', 'w_name'])->keyBy('id'),
        ];

        $me = PO::adminId();
        $can = [
            'edit' => $po->status === 'draft' && AdminPermission::can('po.create'),
            'submit' => $po->status === 'draft' && AdminPermission::can('po.create'),
            'approve' => $po->status === 'pending' && AdminPermission::can('po.approve')
                && (AdminPermission::isSuper() || !in_array($me, [(int) $po->created_by, (int) $po->submitted_by], true)),
            'receive' => in_array($po->status, ['approved', 'partial'], true) && AdminPermission::can('po.receive'),
            'cancel' => in_array($po->status, ['draft', 'pending', 'approved'], true)
                && (AdminPermission::can('po.create') || AdminPermission::can('po.approve'))
                && !$items->where('received_qty', '>', 0)->count(),
        ];
        $selfApprovalBlocked = $po->status === 'pending' && AdminPermission::can('po.approve') && !$can['approve'];

        return view('backend.purchase_order.show', compact(
            'po', 'items', 'receipts', 'receiptItems', 'users', 'branches', 'warehouses', 'places', 'can', 'selfApprovalBlocked'
        ));
    }

    /* ---------------- เปลี่ยนสถานะ ---------------- */

    protected function act($id, callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (RuntimeException $e) {
            return redirect()->route('purchase_orders_show', $id)->with('error', $e->getMessage());
        }
        return redirect()->route('purchase_orders_show', $id)->with('success', $ok);
    }

    public function submit($id)
    {
        return $this->act($id, function () use ($id) {
            PO::submit((int) $id);
        }, 'ส่งอนุมัติเรียบร้อย');
    }

    public function approve($id)
    {
        return $this->act($id, function () use ($id) {
            PO::approve((int) $id);
        }, 'อนุมัติใบสั่งซื้อเรียบร้อย');
    }

    public function reject(Request $request, $id)
    {
        $request->validate(['reject_note' => 'required|string|max:1000'], ['reject_note.required' => 'กรุณาระบุเหตุผลที่ตีกลับ']);
        return $this->act($id, function () use ($id, $request) {
            PO::reject((int) $id, $request->reject_note);
        }, 'ตีกลับเป็นร่างเรียบร้อย');
    }

    public function cancel(Request $request, $id)
    {
        $request->validate(['cancel_note' => 'required|string|max:1000'], ['cancel_note.required' => 'กรุณาระบุเหตุผลที่ยกเลิก']);
        return $this->act($id, function () use ($id, $request) {
            PO::cancel((int) $id, $request->cancel_note);
        }, 'ยกเลิกใบสั่งซื้อเรียบร้อย');
    }

    public function receive(Request $request, $id)
    {
        $request->validate([
            'received_date' => 'required|date',
            'branch_id_fk' => 'required|integer',
            'warehouse_id_fk' => 'required|integer',
            'lines' => 'required|array',
            'lines.*.qty' => 'nullable|integer|min:0',
            'lines.*.lot_expired_date' => 'nullable|date',
        ], [
            'branch_id_fk.required' => 'กรุณาเลือกสาขา',
            'warehouse_id_fk.required' => 'กรุณาเลือกคลัง',
        ]);

        $receiptNo = null;
        return $this->act($id, function () use ($id, $request, &$receiptNo) {
            $receiptNo = PO::receive((int) $id, $request->only(['received_date', 'branch_id_fk', 'warehouse_id_fk', 'supplier_doc_no', 'note']), (array) $request->lines);
        }, 'รับของเข้าคลังเรียบร้อย');
    }

    /* ---------------- พิมพ์ PDF ---------------- */

    public function pdf($id)
    {
        $po = DB::table('purchase_orders')->where('id', $id)->first();
        abort_unless($po, 404);
        $items = DB::table('purchase_order_items')->where('purchase_order_id', $id)->orderBy('id')->get();
        $users = DB::table('member')->whereIn('id', array_filter([$po->created_by, $po->approved_by]) ?: [0])->get(['id', 'username', 'name', 'last_name'])->keyBy('id');
        $warehouse = $po->warehouse_id_fk ? DB::table('warehouse')->where('id', $po->warehouse_id_fk)->first() : null;
        $company = PO::company();

        $pdf = PDF::loadView('backend.purchase_order.pdf', compact('po', 'items', 'users', 'warehouse', 'company'), [], [
            'title' => 'ใบสั่งซื้อ ' . $po->po_no,
            'margin_top' => 10,
            'margin_bottom' => 12,
        ]);
        return $pdf->stream($po->po_no . '.pdf');
    }

    /* ---------------- รายงาน ---------------- */

    public function report(Request $request)
    {
        $dateStart = $request->input('date_start', now()->startOfMonth()->toDateString());
        $dateEnd = $request->input('date_end', now()->toDateString());

        $base = DB::table('purchase_orders')
            ->whereBetween('order_date', [$dateStart, $dateEnd])
            ->where('status', '!=', 'cancelled')
            ->when($request->filled('supplier'), function ($q) use ($request) {
                $q->where('supplier_name', 'like', '%' . $request->supplier . '%');
            });

        $poIds = (clone $base)->pluck('id')->all();

        // มูลค่าที่รับแล้ว = สัดส่วนจำนวนที่รับ × ราคาต่อหน่วย (ก่อน VAT/ส่วนลด)
        $itemAgg = DB::table('purchase_order_items')
            ->whereIn('purchase_order_id', $poIds ?: [0])
            ->selectRaw('SUM(amount) as ordered_amount, SUM(received_qty * unit_price) as received_amount')
            ->first();

        $summary = [
            'po_count' => count($poIds),
            'total' => (float) (clone $base)->sum('total'),
            'pending_approval' => (clone $base)->whereIn('status', ['draft', 'pending'])->count(),
            'outstanding_count' => (clone $base)->whereIn('status', ['approved', 'partial'])->count(),
            'ordered_amount' => (float) ($itemAgg->ordered_amount ?? 0),
            'received_amount' => (float) ($itemAgg->received_amount ?? 0),
        ];

        $bySupplier = (clone $base)
            ->groupBy('supplier_name')
            ->selectRaw('supplier_name, COUNT(*) as po_count, SUM(total) as total')
            ->orderByDesc('total')
            ->get();

        $bySku = DB::table('purchase_order_items')
            ->whereIn('purchase_order_id', $poIds ?: [0])
            ->groupBy('materials_id', 'sku_code', 'name', 'unit_name')
            ->selectRaw('materials_id, sku_code, name, unit_name, SUM(qty) as qty, SUM(received_qty) as received_qty, SUM(amount) as amount, ROUND(SUM(amount) / NULLIF(SUM(qty),0), 2) as avg_price')
            ->orderByDesc('amount')
            ->get();

        $outstanding = DB::table('purchase_orders as p')
            ->whereIn('p.status', ['approved', 'partial'])
            ->when($request->filled('supplier'), function ($q) use ($request) {
                $q->where('p.supplier_name', 'like', '%' . $request->supplier . '%');
            })
            ->leftJoin('purchase_order_items as i', 'i.purchase_order_id', '=', 'p.id')
            ->groupBy('p.id', 'p.po_no', 'p.supplier_name', 'p.order_date', 'p.expected_date', 'p.status', 'p.total')
            ->selectRaw('p.id, p.po_no, p.supplier_name, p.order_date, p.expected_date, p.status, p.total, SUM(i.qty) as qty, SUM(i.received_qty) as received_qty')
            ->orderBy('p.expected_date')
            ->get();

        return view('backend.purchase_order.report', compact('summary', 'bySupplier', 'bySku', 'outstanding', 'dateStart', 'dateEnd'));
    }

    /* ---------------- ค้นหา SKU / ตั้งค่าหัวเอกสาร ---------------- */

    public function sku(Request $request)
    {
        $m = DB::table('matreials')->whereNull('deleted_at')->where('sku_code', trim((string) $request->code))->first();
        if (!$m) {
            return response()->json(['found' => false]);
        }
        $lastPrice = DB::table('purchase_order_items as i')
            ->join('purchase_orders as p', 'p.id', '=', 'i.purchase_order_id')
            ->where('i.materials_id', $m->id)->where('p.status', '!=', 'cancelled')
            ->orderByDesc('i.id')->value('i.unit_price');
        return response()->json([
            'found' => true,
            'name' => $m->materials_name,
            'unit_name' => $m->unit_name,
            'on_hand' => \App\Services\StockService::onHand([$m->id])[$m->id],
            'last_price' => $lastPrice !== null ? (float) $lastPrice : null,
        ]);
    }

    public function company()
    {
        return view('backend.purchase_order.company', ['company' => PO::company()]);
    }

    public function companySave(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255', 'address' => 'nullable|string|max:1000', 'tax_id' => 'nullable|string|max:30', 'phone' => 'nullable|string|max:100']);
        PO::saveCompany($request->only(['name', 'address', 'tax_id', 'phone']));
        return redirect()->route('purchase_orders')->with('success', 'บันทึกหัวเอกสารเรียบร้อย');
    }
}
