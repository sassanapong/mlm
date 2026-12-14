<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\SalePage;
use App\SalePageGroup;
use App\Support\SalePageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// จัดการกลุ่มย่อย (sub lv 2) ของ SalePage: หมวดสินค้า (Dataset) > กลุ่มย่อย > SalePage
class SalePageGroupController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    public function index()
    {
        $categories = SalePageService::categories();
        $groups = SalePageGroup::orderBy('sort')->orderBy('id')->get()->groupBy('category_id');
        $pages = SalePage::select('id', 'name', 'slug', 'status', 'category_id', 'group_id')->orderBy('id')->get()->groupBy('group_id');
        $ungrouped = SalePage::whereNull('group_id')->select('id', 'name', 'status', 'category_id')->orderBy('id')->get();

        return view('backend/salepage_setting/groups', compact('categories', 'groups', 'pages', 'ungrouped') + ['totalGroups' => SalePageGroup::count(), 'grouped' => SalePage::whereNotNull('group_id')->count()]);
    }

    private function validCategory($id): bool
    {
        return collect(SalePageService::categories())->pluck('id')->contains((int) $id);
    }

    public function store(Request $rs)
    {
        $name = mb_substr(trim(strip_tags((string) $rs->input('name'))), 0, 100);
        if ($name === '' || !$this->validCategory($rs->input('category_id'))) {
            return back()->withError('กรุณาเลือกหมวดสินค้าและกรอกชื่อกลุ่มย่อย');
        }
        $cat = (int) $rs->input('category_id');
        if (SalePageGroup::where('category_id', $cat)->where('name', $name)->exists()) {
            return back()->withError('หมวดนี้มีกลุ่มชื่อ "' . $name . '" แล้ว');
        }
        SalePageGroup::create(['category_id' => $cat, 'name' => $name, 'sort' => (int) SalePageGroup::where('category_id', $cat)->max('sort') + 1, 'is_active' => 1]);

        return back()->withSuccess('เพิ่มกลุ่มย่อย "' . $name . '" แล้ว');
    }

    public function update(Request $rs, $id)
    {
        $g = SalePageGroup::findOrFail($id);
        $name = mb_substr(trim(strip_tags((string) $rs->input('name'))), 0, 100);
        if ($name === '') {
            return back()->withError('กรุณากรอกชื่อกลุ่มย่อย');
        }
        if (SalePageGroup::where('category_id', $g->category_id)->where('name', $name)->where('id', '!=', $g->id)->exists()) {
            return back()->withError('หมวดนี้มีกลุ่มชื่อ "' . $name . '" แล้ว');
        }
        $g->name = $name;
        $g->sort = max(0, (int) $rs->input('sort', $g->sort));
        $g->is_active = $rs->boolean('is_active') ? 1 : 0;
        $g->save();

        return back()->withSuccess('บันทึกกลุ่มย่อยแล้ว');
    }

    // ลบกลุ่ม: SalePage ในกลุ่มจะไม่ถูกลบ แค่กลับไปเป็น "ยังไม่จัดกลุ่ม" (คงหมวดไว้)
    public function destroy($id)
    {
        $g = SalePageGroup::findOrFail($id);
        DB::transaction(function () use ($g) {
            SalePage::where('group_id', $g->id)->update(['group_id' => null]);
            $g->delete();
        });

        return back()->withSuccess('ลบกลุ่ม "' . $g->name . '" แล้ว (SalePage ในกลุ่มยังอยู่ ไม่ถูกลบ)');
    }
}
