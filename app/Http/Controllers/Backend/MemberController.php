<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Member;
use App\Reportissue;
use App\ReportissueDoc;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;


class MemberController extends Controller
{


    public function index(Request $request)
    {
        return view('backend/member/index', ['positions' => \App\AdminPosition::orderBy('sort')->orderBy('id')->get()]);
    }

    public function get_data_member(Request $request)
    {

        $data = Member::where(function ($query) use ($request) {
            if ($request->has('Where')) {
                foreach (request('Where') as $key => $val) {
                    if ($val) {
                        if (strpos($val, ',')) {
                            $query->whereIn($key, explode(',', $val));
                        } else {
                            $query->where($key, $val);
                        }
                    }
                }
            }
            if ($request->has('Like')) {
                foreach (request('Like') as $key => $val) {
                    if ($val) {
                        $query->where($key, 'like', '%' . $val . '%');
                    }
                }
            }
        })
            ->get();


        return DataTables::of($data)
            ->setRowClass('intro-x py-4 h-20 zoom-in box')
            ->make(true);
    }


    public function store_member(Request $request)
    {

        $validator = Validator::make(
            $request->all(),
            [
                'username' => 'required|unique:member',
                'password' => 'required|min:6',
                'name' => 'required',
                'last_name' => 'required',
                'phone' => 'required',

                'position_id' => 'required|exists:admin_positions,id',
            ],
            [
                'username.required' => 'กรุณากรอกข้อมูล',
                'username.unique' => 'username นี้ถูกใช้งานแล้ว',
                'password.required' => 'กรุณากรอกข้อมูล',
                'password.min' => 'อย่างน้อย 6 ตัวอักษร',
                'name.required' => 'กรุณากรอกข้อมูล',
                'last_name.required' => 'กรุณากรอกข้อมูล',
                'phone.required' => 'กรุณากรอกข้อมูล',

                'position_id.required' => 'กรุณาเลือกตำแหน่ง',
                'position_id.exists' => 'ตำแหน่งไม่ถูกต้อง',
            ]
        );

        if (!$validator->fails()) {

            $dataprepare = [
                'username' => $request->username,
                'password' => md5($request->password),
                'name' => $request->name,
                'last_name' => $request->last_name,
                'phone' => $request->phone,
                'role' => \App\AdminPosition::find($request->position_id)->name,
                'position_id' => (int) $request->position_id,
                'status' => 1,
            ];

            $query = Member::create($dataprepare);

            if ($query) {
                return response()->json(['status' => 'success'], 200);
            }
        }
        return response()->json(['error' => $validator->errors()]);
    }


    // เปลี่ยนตำแหน่งของผู้ดูแล (ตำแหน่งตัวเองเปลี่ยนไม่ได้ กันล็อกตัวเองออก)
    public function change_position(Request $request)
    {
        $m = Member::find($request->id);
        $p = \App\AdminPosition::find($request->position_id);
        if (!$m || !$p) {
            return response()->json(['status' => 'fail', 'message' => 'ไม่พบข้อมูล']);
        }
        if ((int) $m->id === (int) \Illuminate\Support\Facades\Auth::guard('admin')->id()) {
            return response()->json(['status' => 'fail', 'message' => 'เปลี่ยนตำแหน่งของตัวเองไม่ได้']);
        }
        $m->position_id = $p->id;
        $m->role = $p->name;
        $m->save();

        return response()->json(['status' => 'success']);
    }

    public function data_edit_password(Request $request)
    {
        // ไม่ส่งรหัสผ่าน (hash) ออกไปหน้าเว็บ
        return response()->json(Member::select('id', 'username', 'name', 'last_name', 'phone')->where('id', $request->id)->first());
    }

    // แก้ไขผู้ดูแล: username / ชื่อ / เบอร์ และตั้งรหัสผ่านใหม่ (ของคนอื่นไม่ต้องใช้รหัสเดิม ของตัวเองต้องใช้)
    public function change_password_member(Request $request)
    {
        $member = Member::find($request->id);
        if (!$member) {
            return response()->json(['error' => ['username' => 'ไม่พบข้อมูล']]);
        }
        $validator = Validator::make(
            $request->all(),
            [
                'username' => ['required', 'max:200', \Illuminate\Validation\Rule::unique('member', 'username')->ignore($member->id)],
                'name' => 'required',
                'last_name' => 'required',
                'phone' => 'required',
                'password_new' => 'nullable|min:6',
                'password_new_comfirm' => 'same:password_new',
            ],
            [
                'username.required' => 'กรุณากรอกข้อมูล',
                'username.unique' => 'username นี้ถูกใช้งานแล้ว',
                'name.required' => 'กรุณากรอกข้อมูล',
                'last_name.required' => 'กรุณากรอกข้อมูล',
                'phone.required' => 'กรุณากรอกข้อมูล',
                'password_new.min' => 'อย่างน้อย 6 ตัวอักษร',
                'password_new_comfirm.same' => 'รหัสผ่านใหม่ไม่ตรงกัน',
            ]
        );
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()]);
        }

        $new = (string) $request->password_new;
        $isSelf = (int) $member->id === (int) \Illuminate\Support\Facades\Auth::guard('admin')->id();
        if ($new !== '' && $isSelf && md5((string) $request->password) !== $member->password) {
            return response()->json(['error' => ['password' => 'รหัสผ่านเดิมไม่ถูกต้อง']]);
        }

        $member->fill($request->only('username', 'name', 'last_name', 'phone'));
        if ($new !== '') {
            $member->password = md5($new);
        }
        $member->save();

        return response()->json(['status' => 'success']);
    }

    public function delete_member(Request $request)
    {
        $id = $request->id;
        $status = $request->status;
        if ((int) $id === (int) \Illuminate\Support\Facades\Auth::guard('admin')->id() && (int) $status === 2) {
            return response()->json(['status' => 'fail', 'message' => 'ระงับบัญชีของตัวเองไม่ได้']);
        }
        $Member = Member::where('id', $id)->first();
        $Member->update(['status' => $status]);

        return response()->json(['status' => 'success']);
    }
}
