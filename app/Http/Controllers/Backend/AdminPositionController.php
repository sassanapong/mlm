<?php

namespace App\Http\Controllers\Backend;

use App\AdminPosition;
use App\Http\Controllers\Controller;
use App\Support\AdminMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// ตำแหน่งผู้ดูแลหลังบ้าน + กำหนดว่าตำแหน่งไหนเห็น/เข้าเมนูไหนได้ (ไม่เกี่ยวกับเงิน/โบนัส)
class AdminPositionController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    private function me()
    {
        return Auth::guard('admin')->user();
    }

    public function index()
    {
        $menus = DB::table('admin_position_menus')->get()->groupBy('position_id');
        $counts = DB::table('member')->whereNotNull('position_id')->selectRaw('position_id, count(*) as n')->groupBy('position_id')->pluck('n', 'position_id');
        $positions = AdminPosition::orderBy('sort')->orderBy('id')->get()->map(function ($p) use ($menus, $counts) {
            return ['id' => $p->id, 'name' => $p->name, 'keys' => ($menus[$p->id] ?? collect())->pluck('menu_key')->all(), 'members' => (int) ($counts[$p->id] ?? 0)];
        });

        return view('backend/position/index', [
            'catalog' => AdminMenu::catalog(),
            'total' => count(AdminMenu::keys()),
            'positions' => $positions,
            'myPositionId' => (int) ($this->me()->position_id ?? 0),
        ]);
    }

    private function cleanName(Request $rs): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $rs->input('name')))), 0, 50);
    }

    private function cleanKeys(Request $rs): array
    {
        return array_values(array_unique(array_intersect((array) $rs->input('menus', []), AdminMenu::keys())));
    }

    private function saveKeys(int $positionId, array $keys): void
    {
        DB::table('admin_position_menus')->where('position_id', $positionId)->delete();
        if ($keys) {
            DB::table('admin_position_menus')->insert(array_map(function ($k) use ($positionId) {
                return ['position_id' => $positionId, 'menu_key' => $k];
            }, $keys));
        }
        AdminMenu::reset();
    }

    public function store(Request $rs)
    {
        $name = $this->cleanName($rs);
        if ($name === '') {
            return back()->withInput()->withError('กรุณากรอกชื่อตำแหน่ง');
        }
        if (AdminPosition::where('name', $name)->exists()) {
            return back()->withInput()->withError('มีตำแหน่งชื่อ "' . $name . '" แล้ว');
        }
        $keys = $this->cleanKeys($rs);
        DB::transaction(function () use ($name, $keys) {
            $p = AdminPosition::create(['name' => $name, 'sort' => (int) AdminPosition::max('sort') + 1]);
            $this->saveKeys($p->id, $keys);
        });

        return back()->withSuccess('เพิ่มตำแหน่ง "' . $name . '" แล้ว (' . count($keys) . ' เมนู)');
    }

    public function update(Request $rs, $id)
    {
        $p = AdminPosition::findOrFail($id);
        $name = $this->cleanName($rs);
        if ($name === '') {
            return back()->withError('กรุณากรอกชื่อตำแหน่ง');
        }
        if (AdminPosition::where('name', $name)->where('id', '!=', $p->id)->exists()) {
            return back()->withError('มีตำแหน่งชื่อ "' . $name . '" แล้ว');
        }
        $keys = $this->cleanKeys($rs);
        // กันล็อกตัวเองออก: ตำแหน่งของคนที่กำลังแก้ ต้องยังมีสิทธิ์หน้านี้
        if ((int) ($this->me()->position_id ?? 0) === (int) $p->id && !in_array('admin_position', $keys, true)) {
            return back()->withError('ถอนสิทธิ์ "ตำแหน่งและสิทธิ์เมนู" ออกจากตำแหน่งของตัวเองไม่ได้ เพราะจะแก้สิทธิ์ต่อไม่ได้');
        }
        DB::transaction(function () use ($p, $name, $keys) {
            $p->name = $name;
            $p->save();
            DB::table('member')->where('position_id', $p->id)->update(['role' => $name]);
            $this->saveKeys($p->id, $keys);
        });

        return back()->withSuccess('บันทึกตำแหน่ง "' . $name . '" แล้ว (' . count($keys) . ' เมนู)');
    }

    public function destroy($id)
    {
        $p = AdminPosition::findOrFail($id);
        if ((int) ($this->me()->position_id ?? 0) === (int) $p->id) {
            return back()->withError('ลบตำแหน่งของตัวเองไม่ได้');
        }
        $n = DB::table('member')->where('position_id', $p->id)->count();
        if ($n > 0) {
            return back()->withError('ลบไม่ได้: ยังมีผู้ดูแล ' . $n . ' คนอยู่ในตำแหน่ง "' . $p->name . '" ย้ายตำแหน่งของพวกเขาก่อน');
        }
        DB::transaction(function () use ($p) {
            DB::table('admin_position_menus')->where('position_id', $p->id)->delete();
            $p->delete();
        });

        return back()->withSuccess('ลบตำแหน่ง "' . $p->name . '" แล้ว');
    }
}
