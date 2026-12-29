<?php

namespace App\Http\Controllers\Frontend;

use App\Customers;
use App\AddressProvince;
use App\CustomersAddressCard;
use App\CustomersAddressDelivery;
use App\CustomersBank;
use App\CustomersBenefit;
use App\Jang_pv;
use App\Log_insurance;
use App\eWallet;
use App\Report_bonus_register;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use Haruncpi\LaravelIdGenerator\IdGenerator;
use DB;

class RegisterController extends Controller
{
    public function __construct()
    {
        $this->middleware('customer');
    }

    public function index($upline_id = null, $type = null)
    {

        if ($upline_id || $type) {


            if ($type == 'A' || $type == 'B') {
            } else {
                return redirect('tree')->withError('กรุณาเลือกฝั่งที่ต้องการสมัคร');
            }

            $check_upline_id = DB::table('customers')

                ->where('user_name', '=', $upline_id)
                ->count();

            if ($check_upline_id <= 0) {
                return redirect('tree')->withError('ไม่พบรหัสผู้ Upline');
            }

            $count_type_upline = DB::table('customers')
                ->where('upline_id', '=', $upline_id)
                ->where('type_upline', '=', $type)
                ->count();

            if ($count_type_upline > 0) {
                return redirect('tree')->withError('มีผู้สมัครในสายนี้แล้ว ไม่สามารถสมัครซ้ำได้ กรุณาเลือกสายงานไหม่');
            }
        }

        // BEGIN  data year   ::: age_min 20 age_max >= 80
        $yeay = date('Y');
        $age_min = 17;
        $yeay_thai = date("Y", strtotime($yeay)) + 543 - $age_min;
        $arr_year = [];
        $age_max = 61;
        for ($i = 1; $i < $age_max; $i++) {
            $arr_year[] = date("Y", strtotime($yeay_thai)) - $i;
        }
        // END  data year   ::: age_min 20 age_max >= 80
        $bank = DB::table('dataset_bank')
            ->get();

        // BEGIN Day
        $day = [];
        for ($i = 1; $i < 32; $i++) {
            $day[] = $i;
        }
        // END Day
        rsort($arr_year);

        $province = AddressProvince::orderBy('province_name', 'ASC')->get();

        // PV ขั้นต่ำในการสมัคร = เกณฑ์ขั้นแรกเหนือ MC (ปัจจุบัน MB = 20)
        $pv_min = \App\Support\PositionService::LADDER[1]['pv'];

        if ($upline_id and $type) {
            return view('frontend/register')
                ->with('day', $day)
                ->with('bank', $bank)
                ->with('arr_year', $arr_year)
                ->with('province', $province)
                ->with('pv_min', $pv_min)
                ->with('upline_id', $upline_id)
                ->with('type', $type);
        } else {
            return view('frontend/register')
                ->with('day', $day)
                ->with('bank', $bank)
                ->with('arr_year', $arr_year)
                ->with('province', $province)
                ->with('pv_min', $pv_min);
        }
    }

    public function pv(Request $request)
    {
        $result = DB::table('dataset_qualification')->where('code', $request->val)->first();
        return $result->pv;
    }


    /** เช็คข้อมูลซ้ำแบบทันทีตอนกรอก (บัตรประชาชน / เบอร์โทร / เลขบัญชี) */
    public function check_register_dup(Request $request)
    {
        $value = trim((string) $request->value);
        switch ($request->field) {
            case 'id_card':
                $exists = $value !== '' && Customers::where('id_card', $value)->exists();
                $message = \App\Support\RegisterGuard::MSG_ID_CARD;
                break;
            case 'phone':
                $exists = \App\Support\RegisterGuard::phoneExists($value);
                $message = \App\Support\RegisterGuard::MSG_PHONE;
                break;
            case 'bank_no':
                $exists = \App\Support\RegisterGuard::bankNoExists($value);
                $message = \App\Support\RegisterGuard::MSG_BANK;
                break;
            default:
                return response()->json(['exists' => false]);
        }
        return response()->json(['exists' => $exists, 'message' => $exists ? $message : '']);
    }

    public function store_register(Request $request)
    {

        //return response()->json(['status' => 'fail', 'ms' => 'ลงทะเบียนไม่สำเร็จกรุณาลงทะเบียนไหม่sss']);

        $count_id_card =  Customers::where('id_card', $request->id_card)->count();
        if ($count_id_card >= 1) {
            return response()->json(['status' => 'fail', 'ms' => 'เลขบัตรประชาชนนี้ลงทะเบียนครบ 1 รหัสแล้ว ไม่สามารถลงทะเบียนเพิ่มได้']);
        }
        if ($dup = \App\Support\RegisterGuard::duplicateMessage($request->id_card, $request->phone, $request->bank_no, false)) {
            return response()->json(['status' => 'fail', 'ms' => $dup]);
        }
        // เช็ค PV Sponser
        $pv_register = (float) $request->pv;
        $pv_min = \App\Support\PositionService::LADDER[1]['pv']; // PV ขั้นต่ำในการสมัคร

        if ($pv_register < $pv_min) {
            return response()->json([
                'pvalert' => 'PV ขั้นต่ำในการสมัครคือ ' . number_format($pv_min) . ' PV'
            ]);
        }

        $sponser = Customers::where('user_name', $request->sponser)->first();
        if ($sponser->pv < $pv_register) {
            return response()->json(['pvalert' => 'PV ของท่านไม่เพียงพอ']);
        }
        // End PV Sponser

        /*
        |--------------------------------------------------------------------------
        | ตำแหน่งเริ่มต้น คำนวณจาก PV ที่ผู้สมัครใส่มา
        |--------------------------------------------------------------------------
        |
        | ไม่รับค่าตำแหน่งจากฟอร์มอีกต่อไป คำนวณฝั่ง server เสมอ
        | ด้วยเกณฑ์กลางใน PositionService จะได้ตรงกับการอัพตำแหน่งภายหลัง
        | และทำให้ qualification_id กับ pv_upgrad สอดคล้องกันตั้งแต่วันแรก
        |
        */

        $position_register = \App\Support\PositionService::fromPv($pv_register);

        //BEGIN data validator
        $rule = [
            // BEGIN ข้อมูลส่วนตัว
            'pv' => 'required|numeric|min:' . $pv_min,
            'prefix_name' => 'required',
            'name' => 'required',
            'last_name' => 'required',
            'gender' => 'required',
            'business_name' => 'required',
            'id_card' => \App\Support\RegisterGuard::idCardRule($request->nation_id),
            'phone' => 'required|numeric',
            'day' => 'required',
            'month' => 'required',
            'year' => 'required',
            'nation_id' => 'required',
            'phone' => 'required|numeric',
            // END ข้อมูลส่วนตัว

            // BEGIN ที่อยู่ตามบัตรประชาชน
            'file_card' => 'required|mimes:jpeg,jpg,png',
            'card_address' => 'required',
            'card_moo' => 'required',
            'card_soi' => 'required',
            'card_road' => 'required',
            'card_province' => 'required',
            'card_district' => 'required',
            'card_tambon' => 'required',
            'card_zipcode' => 'required',
            // END ที่อยู่ตามบัตรประชาชน

            //  BEGIN ที่อยู่จัดส่ง
            'same_address' => 'required',
            'same_moo' => 'required',
            'same_soi' => 'required',
            'same_road' => 'required',
            'same_province' => 'required',
            'same_district' => 'required',
            'same_tambon' => 'required',
            'same_zipcode' => 'required',
            // END ที่อยู่จัดส่ง
        ];
        $message_err = [
            // BEGIN ข้อมูลส่วนตัว
            'pv.required' => 'กรุณากรอกข้อมูล',
            'pv.numeric' => 'เป็นตัวเลขเท่านั้น',
            'pv.min' => 'ขั้นต่ำ ' . number_format($pv_min) . ' PV',
            'prefix_name.required' => 'กรุณากรอกข้อมูล',
            'name.required' => 'กรุณากรอกข้อมูล',
            'last_name.required' => 'กรุณากรอกข้อมูล',
            'gender.required' => 'กรุณากรอกข้อมูล',
            'business_name.required' => 'กรุณากรอกข้อมูล',
            'id_card.required' => 'กรุณากรอกข้อมูล',
            'id_card.min' => 'กรุณากรอกให้ครบ 13 หลัก',
            'id_card.digits' => 'เลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก',
            // 'id_card.unique' => 'เลขบัตรนี้ถูกใช้งานแล้ว',
            'phone.required' => 'กรุณากรอกข้อมูล',
            'phone.numeric' => 'เป็นตัวเลขเท่านั้น',
            'day.required' => 'กรุณากรอกข้อมูล',
            'month.required' => 'กรุณากรอกข้อมูล',
            'year.required' => 'กรุณากรอกข้อมูล',
            'nation_id.required' => 'กรุณากรอกข้อมูล',
            'id_card.required' => 'กรุณากรอกข้อมูล',
            'phone.required' => 'กรุณากรอกข้อมูล',
            // END ข้อมูลส่วนตัว

            // BEGIN ที่อยู่ตามบัตรประชาชน
            'file_card.required' => 'กรุณากรอกข้อมูล',
            'file_card.mimes' => 'รองรับไฟล์นามสกุล jpeg,jpg,png เท่านั้น',
            'card_address.required' => 'กรุณากรอกข้อมูล',
            'card_moo.required' => 'กรุณากรอกข้อมูล',
            'card_soi.required' => 'กรุณากรอกข้อมูล',
            'card_road.required' => 'กรุณากรอกข้อมูล',
            'card_province.required' => 'กรุณากรอกข้อมูล',
            'card_district.required' => 'กรุณากรอกข้อมูล',
            'card_tambon.required' => 'กรุณากรอกข้อมูล',
            'card_zipcode.required' => 'กรุณากรอกข้อมูล',
            // END ที่อยู่ตามบัตรประชาชน

            // BEGIN ที่อยู่จัดส่ง
            'same_address.required' => 'กรุณากรอกข้อมูล',
            'same_moo.required' => 'กรุณากรอกข้อมูล',
            'same_soi.required' => 'กรุณากรอกข้อมูล',
            'same_road.required' => 'กรุณากรอกข้อมูล',
            'same_province.required' => 'กรุณากรอกข้อมูล',
            'same_district.required' => 'กรุณากรอกข้อมูล',
            'same_tambon.required' => 'กรุณากรอกข้อมูล',
            'same_zipcode.required' => 'กรุณากรอกข้อมูล',
            // END ที่อยู่จัดส่ง

        ];


        // บังคับแนบบัญชีธนาคารและกรอกข้อมูลบัญชี
        {

            $rule['file_bank'] = 'required|mimes:jpeg,jpg,png';
            $message_err['file_bank.required'] = 'กรุณาแนบรูปสมุดบัญชีธนาคาร';
            $message_err['file_bank.mimes'] = 'รองรับไฟล์นามสกุล jpeg,jpg,png เท่านั้น';

            $rule['bank_name'] = 'required';
            $message_err['bank_name.required'] = 'กรุณากรอกข้อมูล';

            $rule['bank_branch'] = 'required';
            $message_err['bank_branch.required'] = 'กรุณากรอกข้อมูล';

            $rule['bank_no'] = 'required|numeric';
            $message_err['bank_no.required'] = 'กรุณากรอกข้อมูล';
            $message_err['bank_no.numeric'] = 'ใส่เฉพาะตัวเลขเท่านั้น';

            $rule['account_name'] = 'required';
            $message_err['account_name.required'] = 'กรุณากรอกข้อมูล';
        }

        if ($request->name_benefit) {
            $rule['last_name_benefit'] = 'required';
            $message_err['last_name_benefit.required'] = 'กรุณากรอกข้อมูล';
            $rule['involved'] = 'required';
            $message_err['involved.required'] = 'กรุณากรอกข้อมูล';
        }

        $message_err = array_merge($message_err, \App\Support\RegisterGuard::idCardMessages($request->nation_id));

        $validator = Validator::make(
            $request->all(),
            $rule,
            $message_err
        );
        //END data validator


        if (!$validator->fails()) {
            //BEGIN วันเกิด
            $day = $request->day;
            $month = $request->month;
            $year = $request->year;

            $YMD = $year . "-" . $month . "-" . $day;

            $birth_day = date('Y-m-d', strtotime($YMD));
            // END วันเกิด
            $password = substr($request->id_card, -4);

            // BEGIN generatorusername เอา 7 หลัก
            // $user_name = Auth::guard('c_user')->user()->count();
            $user_name = self::gencode_customer();
            $customer_username = DB::table('customers')
                ->where('user_name', $user_name)
                ->count();

            if ($customer_username > 0) {
                $x = 'start';
                $i = 0;
                while ($x == 'start') {
                    $customer_username = DB::table('customers')
                        ->where('user_name', $user_name)
                        ->count();
                    if ($customer_username == 0) {
                        $x = 'stop';
                    } else {
                        $user_name = self::gencode_customer();
                    }
                }
            }



            // END generatorusername เอา 7 หลัก

            $request->sponser;

            if ($request->type_upline and $request->type_upline and ($request->type_upline == 'A' || $request->type_upline == 'B')) {
                $data = ['upline_id' => $request->upline_id, 'type' => $request->type_upline];
            } else {

                $data = \App\Http\Controllers\Frontend\FC\UplineController::uplineAB($request->sponser);
                if ($data['status'] == 'fail') {
                    return response()->json(['status' => 'fail', 'ms' => 'ลงทะเบียนไม่สำเร็จไม่สามารถหาสายงาน Upline ได้']);
                }
            }

            $start_month = date('Y-m-d');
            $mt_mount_new = strtotime("+33 Day", strtotime($start_month));

            if ($position_register == 'VVIP' || $position_register == 'VIP' || $position_register == 'MO') {

                $insurance_date = date('Y-m-d', strtotime("+1 years", strtotime($start_month)));
                $log_insurance_data = [
                    'user_name' => $user_name,
                    'old_exprie_date' => null,
                    'new_exprie_date' => $insurance_date,
                    'position' => $position_register,
                    'pv' => $pv_register,
                    'status' => 'success',
                    'type' => 'register',
                ];
                Log_insurance::create($log_insurance_data);

                $customer = [
                    'user_name' => $user_name,
                    'expire_date' => date('Y-m-d', $mt_mount_new),
                    'expire_date_bonus' => date('Y-m-d', $mt_mount_new),
                    'expire_date_bonus_balance' => date('Y-m-d', $mt_mount_new),

                    'expire_insurance_date' => $insurance_date,
                    'password' => md5($password),
                    'upline_id' => $data['upline_id'],
                    'type_upline' => $data['type'],


                    'terms_accepted' => 'yes',
                    'terms_accepted_date' => now(),


                    'introduce_id' => $request->sponser,

                    'prefix_name' => $request->prefix_name,
                    'name' => $request->name,
                    'last_name' => $request->last_name,
                    'gender' => $request->gender,
                    'business_name' => $request->business_name,
                    'phone' => $request->phone,
                    'birth_day' => $birth_day,
                    'nation_id' => \App\Support\RegisterGuard::nationName($request->nation_id),
                    'business_location_id' => $request->nation_id,
                    'qualification_id' => $position_register,
                    'id_card' => $request->id_card,
                    'phone' => $request->phone,
                    'email' => $request->email,
                    'line_id' => $request->line_id,
                    'pv_upgrad' => $pv_register,
                    'vvip_register_type' => 'register',
                    'facebook' => $request->facebook,
                    'regis_doc4_status' => 0,
                    'regis_doc1_status' => 3,
                ];
            } else {
                $insurance_date = null;

                $customer = [
                    'user_name' => $user_name,
                    'expire_date' => date('Y-m-d', $mt_mount_new),
                    'expire_insurance_date' => $insurance_date,
                    'password' => md5($password),
                    'terms_accepted' => 'yes',
                    'terms_accepted_date' => now(),

                    'upline_id' => $data['upline_id'],
                    'introduce_id' => $request->sponser,
                    'type_upline' => $data['type'],


                    'prefix_name' => $request->prefix_name,
                    'name' => $request->name,
                    'last_name' => $request->last_name,
                    'gender' => $request->gender,
                    'business_name' => $request->business_name,
                    'phone' => $request->phone,
                    'birth_day' => $birth_day,
                    'nation_id' => \App\Support\RegisterGuard::nationName($request->nation_id),
                    'business_location_id' => $request->nation_id,
                    'qualification_id' => $position_register,
                    'id_card' => $request->id_card,
                    'phone' => $request->phone,
                    'email' => $request->email,
                    'line_id' => $request->line_id,
                    'pv_upgrad' => $pv_register,
                    'vvip_register_type' => 'register',
                    'facebook' => $request->facebook,
                    'regis_doc4_status' => 0,
                    'regis_doc1_status' => 3,
                ];
            }


            $insert_customer = Customers::create($customer);

            $customer_username = $request->sponser;
            // $customer_username = $user_name;
            $arr_user = array();
            $report_bonus_register = array();


            $code_bonus =  \App\Http\Controllers\Frontend\FC\RunCodeController::db_code_bonus(2);

            for ($i = 1; $i <= 5; $i++) {
                $x = 'start';
                $data_user =  DB::table('customers')
                    ->select(
                        'customers.name',
                        'customers.last_name',
                        'customers.user_name',
                        'customers.introduce_id',
                        'customers.qualification_id',
                        'customers.expire_date',
                        'customers.status_customer'
                    )
                    // ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=','customers.qualification_id')
                    ->where('user_name', '=', $customer_username)
                    ->first();
                if ($i == 1 && !empty($data_user)) {
                    $name_g1 = $data_user->name . ' ' . $data_user->last_name;
                }
                // dd($customer_username);

                if (empty($data_user)) {
                    $i = 5;
                    //$rs = Report_bonus_register::insert($report_bonus_register);

                } else {
                    while ($x = 'start') {
                        if (
                            empty($data_user->name) || $data_user->qualification_id == 'MC'
                            || $data_user->status_customer == 'cancel'
                        ) {
                            // ไต่ขึ้นไปหา upline คนถัดไป ต้องเลื่อน username ก่อนค่อย query ไม่งั้นวน query คนเดิมซ้ำ
                            $customer_username = @$data_user->introduce_id;

                            // สุดสายเเล้ว ไม่มี upline ต่อ ออกจาก loop กันวนไม่รู้จบ
                            if (empty($customer_username)) {
                                $x = 'stop';
                                break;
                            }

                            $data_user =  DB::table('customers')
                                ->select(
                                    'customers.name',
                                    'customers.last_name',
                                    'customers.user_name',
                                    'customers.introduce_id',
                                    'customers.qualification_id',
                                    'customers.expire_date',
                                    'customers.status_customer'
                                )
                                // ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=','customers.qualification_id')
                                ->where('user_name', '=', $customer_username)
                                ->first();

                            // ไม่มีรหัส upline นี้ในระบบ ออกจาก loop กันวนไม่รู้จบ
                            if (empty($data_user)) {
                                $x = 'stop';
                                break;
                            }
                        } else {
                            if ($data_user->qualification_id == '' || $data_user->qualification_id == null || $data_user->qualification_id == '-') {
                                $qualification_id = 'MC';
                            } else {
                                $qualification_id = $data_user->qualification_id;
                            }
                            $report_bonus_register[$i]['user_name'] = $request->sponser;
                            $report_bonus_register[$i]['name'] = $name_g1;
                            $report_bonus_register[$i]['regis_user_name'] = $user_name;
                            $report_bonus_register[$i]['regis_user_introduce_id'] = $customer_username;
                            $report_bonus_register[$i]['regis_name'] = $request->name . ' ' . $request->last_name;
                            $report_bonus_register[$i]['user_name_g'] = $data_user->user_name;
                            $report_bonus_register[$i]['name_g'] = $data_user->name . ' ' . $data_user->last_name;
                            $report_bonus_register[$i]['qualification'] = $qualification_id;
                            $report_bonus_register[$i]['g'] = $i;
                            $report_bonus_register[$i]['pv'] = $pv_register;
                            $report_bonus_register[$i]['code_bonus'] = $code_bonus;
                            $report_bonus_register[$i]['type'] = 'register';
                            $arr_user[$i]['user_name'] = $data_user->user_name;
                            $arr_user[$i]['lv'] = [$i];
                            if ($i == 1) {

                                $arr_user[$i]['pv'] = $pv_register;
                                $arr_user[$i]['position'] = $qualification_id;


                                if ($qualification_id == 'MC') {
                                    $report_bonus_register[$i]['bonus'] = 0;
                                    $arr_user[$i]['bonus'] = 0;
                                } else {


                                    if ($qualification_id == 'MB') {
                                        $report_bonus_register[$i]['percen'] = 50;
                                        $rate = 50;
                                    } elseif ($qualification_id == 'MO') {
                                        $report_bonus_register[$i]['percen'] = 70;
                                        $rate = 70;
                                    } elseif ($qualification_id == 'VIP') {
                                        $report_bonus_register[$i]['percen'] = 90;
                                        $rate = 90;
                                    } else {
                                        $report_bonus_register[$i]['percen'] = 120;
                                        $rate = 120;
                                    }

                                    $wallet_total =  round($pv_register *  $rate / 100, 3);
                                    $arr_user[$i]['bonus'] = $wallet_total;
                                    $report_bonus_register[$i]['tax_total'] =  round($wallet_total * 3 / 100, 3);
                                    $report_bonus_register[$i]['bonus_full'] = $wallet_total;
                                    $report_bonus_register[$i]['bonus'] =  round($wallet_total - $wallet_total * 3 / 100, 3);
                                }
                            } elseif ($i == 2) {
                                $report_bonus_register[$i]['percen'] = 5;
                                $arr_user[$i]['pv'] = $pv_register;
                                $arr_user[$i]['position'] = $qualification_id;
                                if ($qualification_id == 'MC' || $qualification_id == 'MB') {
                                    $report_bonus_register[$i]['bonus'] = 0;
                                    $arr_user[$i]['bonus'] = 0;
                                } else {

                                    $wallet_total = round($pv_register * 5 / 100, 3);
                                    $arr_user[$i]['bonus'] = $wallet_total;
                                    $report_bonus_register[$i]['tax_total'] = round($wallet_total * 3 / 100, 3);
                                    $report_bonus_register[$i]['bonus_full'] = $wallet_total;
                                    $report_bonus_register[$i]['bonus'] = round($wallet_total - $wallet_total * 3 / 100, 3);
                                }
                            } elseif ($i == 3) {
                                $report_bonus_register[$i]['percen'] =  5;
                                $arr_user[$i]['pv'] = $pv_register;
                                $arr_user[$i]['position'] = $qualification_id;
                                if ($qualification_id == 'MC' || $qualification_id == 'MB' || $qualification_id == 'MO') {
                                    $report_bonus_register[$i]['tax_total'] = 0;
                                    $report_bonus_register[$i]['bonus_full'] = 0;
                                    $report_bonus_register[$i]['bonus'] = 0;
                                    $arr_user[$i]['bonus'] = 0;
                                } else {

                                    $wallet_total =  round($pv_register * 5 / 100, 3);
                                    $arr_user[$i]['bonus'] = $wallet_total;
                                    $report_bonus_register[$i]['tax_total'] = round($wallet_total * 3 / 100, 3);
                                    $report_bonus_register[$i]['bonus_full'] = $wallet_total;
                                    $report_bonus_register[$i]['bonus'] =  round($wallet_total - $wallet_total * 3 / 100, 3);
                                }
                            } elseif ($i == 4) {
                                $report_bonus_register[$i]['percen'] = 3;
                                $arr_user[$i]['pv'] = $pv_register;
                                $arr_user[$i]['position'] = $qualification_id;
                                if ($qualification_id == 'MC' || $qualification_id == 'MB' || $qualification_id == 'MO' || $qualification_id == 'VIP') {
                                    $report_bonus_register[$i]['tax_total'] = 0;
                                    $report_bonus_register[$i]['bonus_full'] = 0;
                                    $report_bonus_register[$i]['bonus'] = 0;
                                    $arr_user[$i]['bonus'] = 0;
                                } else {

                                    $wallet_total = $pv_register * 3 / 100;
                                    $arr_user[$i]['bonus'] = $wallet_total;
                                    $report_bonus_register[$i]['tax_total'] = $wallet_total * 3 / 100;
                                    $report_bonus_register[$i]['bonus_full'] = $wallet_total;
                                    $report_bonus_register[$i]['bonus'] = $wallet_total - $wallet_total * 3 / 100;
                                }
                            } elseif ($i == 5) {
                                $report_bonus_register[$i]['percen'] = 2;
                                $arr_user[$i]['pv'] = $pv_register;
                                $arr_user[$i]['position'] = $qualification_id;
                                if ($qualification_id == 'MC' || $qualification_id == 'MB' || $qualification_id == 'MO' || $qualification_id == 'VIP') {
                                    $report_bonus_register[$i]['tax_total'] = 0;
                                    $report_bonus_register[$i]['bonus_full'] = 0;
                                    $report_bonus_register[$i]['bonus'] = 0;
                                    $arr_user[$i]['bonus'] = 0;
                                } else {

                                    $wallet_total = $pv_register * 2 / 100;
                                    $arr_user[$i]['bonus'] = $wallet_total;
                                    $report_bonus_register[$i]['tax_total'] = $wallet_total * 3 / 100;
                                    $report_bonus_register[$i]['bonus_full'] = $wallet_total;
                                    $report_bonus_register[$i]['bonus'] = $wallet_total - $wallet_total * 3 / 100;
                                }
                            }

                            $customer_username = $data_user->introduce_id;
                            $x = 'stop';
                            break;
                        }
                    }
                }
            }


            try {
                DB::BeginTransaction();
                foreach ($report_bonus_register as $value) {
                    DB::table('report_bonus_register')
                        ->updateOrInsert(
                            ['user_name' => $value['user_name'], 'regis_user_name' => $value['regis_user_name'], 'g' => $value['g'], 'type' => $value['type']],
                            $value
                        );
                }



                // หัก PV Sponser
                $sponser = Customers::where('user_name', $request->sponser)->first();
                // End PV Sponser




                $code =   \App\Http\Controllers\Frontend\FC\RunCodeController::db_code_pv();


                $jang_pv = [
                    'code' => $code,
                    'customer_username' => $sponser->user_name,
                    'to_customer_username' => $user_name,
                    'position' => $position_register,
                    'pv_old' => $sponser->pv,
                    'pv' => $pv_register,
                    'pv_balance' => $sponser->pv - $pv_register,
                    'type' => '4',
                    'status' => 'Success'
                ];

                $sponser->pv = $sponser->pv - $pv_register;
                $sponser->save();

                $insert_jangpv = Jang_pv::create($jang_pv);


                if ($request->file_card) {

                    $url = 'images/customers_card/' . date('Ym');
                    $imageName = $request->file_card->extension();
                    $filenametostore =  date("YmdHis") . '.' . $insert_customer->id . "." . $imageName;
                    $request->file_card->move($url,  $filenametostore);

                    $CustomersAddressCard = [
                        'customers_id' => $insert_customer->id,
                        'user_name' => $user_name,
                        'url' => $url,
                        'img_card' => $filenametostore,
                        'address' => $request->card_address,
                        'moo' => $request->card_moo,
                        'soi' => $request->card_soi,
                        'road' => $request->card_road,
                        'tambon' => $request->card_tambon,
                        'district' => $request->card_district,
                        'province' => $request->card_province,
                        'zipcode' => $request->card_zipcode,
                        'phone' => $request->card_phone,
                    ];

                    // $query_address_card = CustomersAddressCard::create($CustomersAddressCard);
                    $query_address_card = CustomersAddressCard::updateOrInsert([
                        'customers_id' => $insert_customer->id
                    ], $CustomersAddressCard);

                    //END ข้อมูล บัตรประชาชน

                    //BEGIN สถานะว่า เอาข้อมูลมาจากไหน 1= บปช , 2= กรอกมาเอง
                    if ($request->status_address) {
                        $status_address = 1;
                    } else {
                        $status_address = 2;
                    }
                    //END สถานะว่า เอาข้อมูลมาจากไหน 1= บปช , 2= กรอกมาเอง
                    // BEGIN ที่อยู่ในการจัดส่ง
                    $CustomersAddressDelivery = [
                        'customers_id' => $insert_customer->id,
                        'user_name' => $user_name,
                        'address' => $request->same_address,
                        'moo' => $request->same_moo,
                        'soi' => $request->same_soi,
                        'road' => $request->same_road,
                        'tambon' => $request->same_tambon,
                        'district' => $request->same_district,
                        'province' => $request->same_province,
                        'zipcode' => $request->same_zipcode,
                        'phone' => $request->same_phone,
                        'status' => $status_address,
                    ];

                    $query_address_delivery = CustomersAddressDelivery::updateOrInsert([
                        'customers_id' => $insert_customer->id
                    ], $CustomersAddressDelivery);
                    // $query_address_delivery = CustomersAddressDelivery::create($CustomersAddressDelivery);
                    // END ที่อยู่ในการจัดส่ง

                    // BEGIN ข้อมูลธนาคาร
                    if ($request->file_bank) {

                        $url = 'images/customers_bank/' . date('Ym');
                        $imageName = $request->file_bank->extension();
                        $filenametostore =  date("YmdHis") . '.' . $insert_customer->id . "." . $imageName;
                        $request->file_bank->move($url,  $filenametostore);

                        $bank = DB::table('dataset_bank')
                            ->where('id', '=', $request->bank_name)
                            ->first();

                        $CustomersBank = [
                            'customers_id' => $insert_customer->id,
                            'user_name' => $user_name,
                            'url' => $url,
                            'img_bank' => $filenametostore,
                            'bank_name' => $bank->name,
                            'bank_id_fk' => $bank->id,
                            'code_bank' => $bank->code,
                            'bank_branch' => $request->bank_branch,
                            'bank_no' => $request->bank_no,
                            'account_name' => $request->account_name
                            // 'regis_doc4_status' => 3
                        ];



                        $rquery_bamk = CustomersBank::updateOrInsert([
                            'customers_id' => $insert_customer->id
                        ], $CustomersBank);

                        // $rquery_bamk = CustomersBank::create($CustomersBank);

                        Customers::where('id', $insert_customer->id)->update(['regis_doc4_status' => 3]);
                    }
                    // END ข้อมูลธนาคาร


                    // BEGIN  ผู้รับผลประโยชน์
                    if ($request->name_benefit) {

                        $CustomersBenefit = [
                            'customers_id' => $insert_customer->id,
                            'user_name' => $user_name,
                            'name' => $request->name_benefit,
                            'last_name' => $request->last_name_benefit,
                            'involved' => $request->involved,
                        ];

                        $qurey_customers_benefit = CustomersBenefit::create($CustomersBenefit);
                    }
                    // END  ผู้รับผลประโยชน์

                    $data_result = [
                        'prefix_name' => $request->prefix_name,
                        'name' => $request->name,
                        'last_name' => $request->last_name,
                        'business_name' => $request->business_name,
                        'user_name' => $user_name,
                        'password' => $password,
                    ];


                    $report_bonus_register = DB::table('report_bonus_register')
                        ->where('status', '=', 'panding')
                        ->where('bonus', '>', 0)
                        ->where('code_bonus', '=', $code_bonus)
                        ->where('regis_user_name', '=', $user_name)
                        ->get();

                    foreach ($report_bonus_register as $value) {


                        if ($value->bonus > 0) {


                            $wallet_g = DB::table('customers')
                                ->select('ewallet', 'id', 'user_name', 'ewallet_use', 'bonus_total')
                                ->where('user_name', $value->user_name_g)
                                ->first();

                            if ($wallet_g->ewallet == '' || empty($wallet_g->ewallet)) {
                                $wallet_g_user = 0;
                            } else {

                                $wallet_g_user = $wallet_g->ewallet;
                            }

                            if ($wallet_g->bonus_total == '' || empty($wallet_g->bonus_total)) {
                                $bonus_total = 0 + $value->bonus;
                            } else {

                                $bonus_total = $wallet_g->bonus_total + $value->bonus;
                            }

                            if ($wallet_g->ewallet_use == '' || empty($wallet_g->ewallet_use)) {
                                $ewallet_use = 0;
                            } else {

                                $ewallet_use = $wallet_g->ewallet_use;
                            }
                            $eWallet_register = new eWallet();
                            $wallet_g_total = $wallet_g_user + $value->bonus;
                            $ewallet_use_total =  $ewallet_use + $value->bonus;

                            $eWallet_register->transaction_code = $code_bonus;
                            $eWallet_register->customers_id_fk = $wallet_g->id;
                            $eWallet_register->customer_username = $value->user_name_g;
                            // $eWallet_register->customers_id_receive = $user->id;
                            // $eWallet_register->customers_name_receive = $user->user_name;
                            $eWallet_register->tax_total = $value->tax_total;
                            $eWallet_register->bonus_full = $value->bonus_full;
                            $eWallet_register->amt = $value->bonus;
                            $eWallet_register->old_balance = $wallet_g_user;
                            $eWallet_register->balance = $wallet_g_total;
                            $eWallet_register->type = 10;
                            $eWallet_register->note_orther = 'โบนัสขยายธุรกิจ รหัส ' . $value->user_name . 'แนะนำรหัส ' . $value->regis_user_name;
                            $eWallet_register->receive_date = now();
                            $eWallet_register->receive_time = now();
                            $eWallet_register->status = 2;

                            DB::table('customers')
                                ->where('user_name', $value->user_name_g)
                                ->update(['ewallet' => $wallet_g_total, 'ewallet_use' => $ewallet_use_total, 'bonus_total' => $bonus_total]);

                            DB::table('report_bonus_register')
                                ->where('user_name_g',  $value->user_name_g)
                                ->where('code_bonus', '=', $code_bonus)
                                ->where('regis_user_name', '=', $value->regis_user_name)
                                ->where('g', '=', $value->g)
                                ->update(['status' => 'success']);

                            $eWallet_register->save();
                        } else {
                            DB::table('report_bonus_register')
                                ->where('user_name_g',  $value->user_name_g)
                                ->where('code_bonus', '=', $code_bonus)
                                ->where('regis_user_name', '=', $value->regis_user_name)
                                ->where('g', '=', $value->g)
                                ->update(['status' => 'success']);
                        }
                    }

                    // ---- โบนัส STAR ReCash ----
                    // ชั้นที่ 1 ได้ต่ำกว่าเพดาน 120% (MB=50 MO=70 VIP=90) ส่วนต่างวิ่งขึ้นไปตามสายผู้แนะนำ
                    // จ่ายให้คนแรกที่ถือตำแหน่ง STAR ขึ้นไป และ expire_date_bonus มากกว่าวันปัจจุบัน
                    \App\Http\Controllers\Frontend\StarReCashController::pay($code_bonus, $user_name, 'register');

                    // self::up_lv($request->sponser);

                    //คำนวนตำแหน่งไหม่

                    DB::commit();
                    return response()->json(['status' => 'success', 'data_result' => $data_result], 200);
                }
            } catch (Exception $e) {
                DB::rollback();
                // dd( $validator->errors());
                return response()->json(['status' => 'fail', 'ms' => 'ลงทะเบียนไม่สำเร็จกรุณาลงทะเบียนไหม่']);
            }
        }

        //return  redirect('register')->withError('ลงทะเบียนไม่สำเร็จ');
        // dd($validator->errors());

        return response()->json(['ms' => 'กรุณากรอกข้อมูให้ครบถ้วนก่อนลงทะเบียน', 'error' => $validator->errors()]);
    }

    public static function up_lv($customers_user_name)
    {

        $data_user_upposition =  DB::table('customers')
            ->select(
                'customers.name',
                'customers.last_name',
                'bonus_total',
                'customers.user_name',
                'customers.upline_id',
                'customers.introduce_id',
                'customers.qualification_id',
                'customers.expire_date',
                'dataset_qualification.id as qualification_id_fk',

                'pv_upgrad',
                'qualification_id',
                'pv_today_downline_a',
                'pv_today_downline_b'
            )
            ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            ->where('user_name', '=', $customers_user_name)

            ->first();


        $data_user =  DB::table('customers')
            ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            ->where('customers.introduce_id', '=', $data_user_upposition->user_name)
            ->where('dataset_qualification.id', '=', 9)
            ->count();

        if (
            $data_user >= 4 and $data_user_upposition->qualification_id_fk == 9 and $data_user_upposition->pv_upgrad >= 6000
        ) { //MD

            $update_position = DB::table('customers')
                ->where('user_name', $data_user_upposition->user_name)
                ->update(['qualification_id' => 'MD']);

            DB::table('log_up_vl')->insert([
                'user_name' => $data_user_upposition->user_name,
                'introduce_id' => $data_user_upposition->introduce_id,
                'bonus_total' => $data_user_upposition->bonus_total,
                'old_lavel' => $data_user->code,
                'new_lavel' => 'MD',
                'status' => 'success'
            ]);

            return 'MD Success';
        }


        $mr =  DB::table('customers')
            ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            ->where('customers.introduce_id', '=', $data_user_upposition->user_name)
            ->where('dataset_qualification.id', '=', 8)
            ->count();
        if (
            $mr >= 4 and $data_user_upposition->qualification_id_fk == 8  and $data_user_upposition->pv_upgrad >= 6000
        ) {

            $update_position = DB::table('customers')
                ->where('user_name', $data_user_upposition->user_name)
                ->update(['qualification_id' => 'ME']);
            $position =  'ME';
            DB::table('log_up_vl')->insert([
                'user_name' => $data_user_upposition->user_name,
                'introduce_id' => $data_user_upposition->introduce_id,
                'bonus_total' => $data_user_upposition->bonus_total,
                'old_lavel' => $data_user_upposition->qualification_id,
                'new_lavel' => 'ME',
                'status' => 'success'
            ]);

            return 'ME Success';
        }



        $mg =  DB::table('customers')
            ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            ->where('customers.introduce_id', '=', $data_user_upposition->user_name)
            ->where('dataset_qualification.id', '=', 7)
            ->count();
        if (
            $mg >= 4 and $data_user_upposition->qualification_id_fk == 7 and $data_user_upposition->pv_upgrad >= 6000
        ) {


            $update_position = DB::table('customers')
                ->where('user_name', $data_user_upposition->user_name)
                ->update(['qualification_id' => 'MR']);
            $position =  'MR';
            DB::table('log_up_vl')->insert([
                'user_name' => $data_user_upposition->user_name,
                'introduce_id' => $data_user_upposition->introduce_id,
                'bonus_total' => $data_user_upposition->bonus_total,
                'old_lavel' => $data_user_upposition->qualification_id,
                'new_lavel' => 'MR',
                'status' => 'success'
            ]);
        }



        $svvip =  DB::table('customers')
            ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            ->where('customers.introduce_id', '=', $data_user_upposition->user_name)
            ->where('dataset_qualification.id', '=', 6)
            ->count();
        if (
            $svvip >= 4 and $data_user_upposition->qualification_id_fk == 6  and $data_user_upposition->pv_upgrad >= 6000
        ) {

            $update_position = DB::table('customers')
                ->where('user_name', $data_user_upposition->user_name)
                ->update(['qualification_id' => 'MG']);
            $position =  'MG';
            DB::table('log_up_vl')->insert([
                'user_name' => $data_user_upposition->user_name,
                'introduce_id' => $data_user_upposition->introduce_id,
                'bonus_total' => $data_user_upposition->bonus_total,
                'old_lavel' => $data_user_upposition->qualification_id,
                'new_lavel' => 'MG',
                'status' => 'success'
            ]);
        }


        $xvvip =  DB::table('customers')
            ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            ->where('customers.introduce_id', '=', $data_user_upposition->user_name)
            ->where('dataset_qualification.id', '=', 5)
            ->count();

        if (
            $svvip >= 4 and $data_user_upposition->qualification_id_fk == 5 and $data_user_upposition->pv_upgrad >= 3600
        ) {

            $update_position = DB::table('customers')
                ->where('user_name', $data_user_upposition->user_name)
                ->update(['qualification_id' => 'SVVIP']);
            $position =  'SVVIP';


            DB::table('log_up_vl')->insert([
                'user_name' => $data_user_upposition->user_name,
                'introduce_id' => $data_user_upposition->introduce_id,
                'bonus_total' => $data_user_upposition->bonus_total,
                'old_lavel' => $data_user_upposition->qualification_id,
                'new_lavel' => 'SVVIP',
                'status' => 'success'
            ]);
        }



        if (
            $data_user_upposition->qualification_id_fk == 4
            and $data_user_upposition->pv_today_downline_a >= 30000
            and $data_user_upposition->pv_today_downline_b >= 30000
            and $data_user_upposition->pv_upgrad >= 2400
        ) {

            $update_position = DB::table('customers')
                ->where('user_name', $data_user_upposition->user_name)
                ->update(['qualification_id' => 'XVVIP']);
            $position =  'XVVIP';
            DB::table('log_up_vl')->insert([
                'user_name' => $data_user_upposition->user_name,
                'introduce_id' => $data_user_upposition->introduce_id,
                'old_lavel' => $data_user_upposition->qualification_id,
                'new_lavel' => 'XVVIP',
                'bonus_total' => $data_user_upposition->bonus_total,
                'status' => 'success'
            ]);

            return 'XVVIP Success';
        }
    }

    public static function check_sponser(Request $rs)
    { //คนแนะนำ//คนสร้าง

        $introduce_id = $rs->sponser;
        $user_create = $rs->user_name;
        $data_user = DB::table('customers')
            ->select('upline_id', 'user_name', 'name', 'last_name')
            ->where('user_name', '=', $introduce_id)
            ->first();

        if (!empty($data_user)) {

            if ($introduce_id == $user_create) {
                $resule = ['status' => 'success', 'message' => 'My Account', 'data' => $data_user];
                return $resule;
            }

            $upline_id = $data_user->upline_id;


            //หาด้านบนตัวเอง
            $upline_id_arr = array();

            $data_account = DB::table('customers')
                ->select('upline_id', 'user_name', 'name', 'last_name')
                ->where('user_name', '=', $upline_id)
                ->first();

            if (empty($data_account)) {
                $username = null;
                $j = 0;
            } else {
                $username = $data_account->upline_id;
                $j = 2;
            }

            for ($i = 1; $i <= $j; $i++) {
                if ($username == 'AA') {
                    $upline_id_arr[] = $data_account->user_name;
                    $j = 0;
                } else {
                    $data_account = DB::table('customers')
                        ->select('upline_id', 'user_name', 'name', 'last_name')
                        ->where('user_name', '=', $username)
                        ->first();

                    if (empty($data_account)) {
                        $j = 0;
                    } else {
                        $upline_id_arr[] = $data_account->user_name;
                        $username = $data_account->upline_id;

                        if ($data_account->user_name == $user_create) {
                            $j = 0;
                        } else {
                            $j = $j + 1;
                        }
                    }
                }
            }

            //return $resule;

            if (in_array($user_create, $upline_id_arr)) {
                $resule = ['status' => 'success', 'message' => 'เปลี่ยนผู้แนะนำสำเร็จ', 'data' => $data_user];
            } else {
                $resule = ['status' => 'fail', 'message' => 'ไม่พบรหัสสมาชิกดังกล่าวหรือไม่ได้อยู่ในสายงานเดียวกัน', 'data' => null];
            }
            return $resule;
        } else {
            $resule = ['status' => 'fail', 'message' => 'ไม่พบข้อมูลผู้ใช้งานรหัสนี้'];
            return $resule;
        }
    }


    public static function gencode_customer()
    {
        $alphabet = '0123456789';
        $user = array(); //remember to declare $pass as an array
        $alphaLength = strlen($alphabet) - 1; //put the length -1 in cache
        for ($i = 0; $i < 6; $i++) {
            $n = rand(0, $alphaLength);
            $user[] = $alphabet[$n];
        }
        $user = implode($user);
        $user = 'A' . $user;
        return $user;
    }


    public static function runbonus_not_thai($user_name)
    {

        $data = DB::table('customers')
            ->where('user_name', $user_name)
            ->first();

        if (empty($data)) {
            $rs = ['status' => 'fail', 'ms' => 'ไม่มีรหัสนี้ในระบบ'];
            return $rs;
        }

        if ($data->business_location_id == 1) {
            $rs = ['status' => 'fail', 'ms' => 'รหัสนี้ไม่ใช่ต่างชาติ'];
            return $rs;
        }

        if ($data->status_runbonus_not_thai == 'success') {
            $rs = ['status' => 'fail', 'ms' => 'รหัสนี้ถูกคำนวนไปเเล้ว'];
            return $rs;
        }


        $report_bonus_register = DB::table('report_bonus_register')
            ->where('status', '=', 'panding')
            ->where('bonus', '>', 0)
            ->where('regis_user_name', '=', $user_name)
            ->get();

        foreach ($report_bonus_register as $value) {


            if ($value->bonus > 0) {

                $wallet_g = DB::table('customers')
                    ->select('ewallet', 'id', 'user_name', 'ewallet_use', 'bonus_total')
                    ->where('user_name', $value->user_name_g)
                    ->first();

                if ($wallet_g->ewallet == '' || empty($wallet_g->ewallet)) {
                    $wallet_g_user = 0;
                } else {

                    $wallet_g_user = $wallet_g->ewallet;
                }

                if ($wallet_g->bonus_total == '' || empty($wallet_g->bonus_total)) {
                    $bonus_total = 0 + $value->bonus;
                } else {

                    $bonus_total = $wallet_g->bonus_total + $value->bonus;
                }

                if ($wallet_g->ewallet_use == '' || empty($wallet_g->ewallet_use)) {
                    $ewallet_use = 0;
                } else {

                    $ewallet_use = $wallet_g->ewallet_use;
                }
                $eWallet_register = new eWallet();
                $wallet_g_total = $wallet_g_user +  $value->bonus;
                $ewallet_use_total =  $ewallet_use + $value->bonus;

                $eWallet_register->transaction_code = $value->code_bonus;
                $eWallet_register->customers_id_fk = $wallet_g->id;
                $eWallet_register->customer_username = $value->user_name_g;
                // $eWallet_register->customers_id_receive = $user->id;
                // $eWallet_register->customers_name_receive = $user->user_name;
                $eWallet_register->tax_total = $value->tax_total;
                $eWallet_register->bonus_full = $value->bonus_full;
                $eWallet_register->amt = $value->bonus;
                $eWallet_register->old_balance = $wallet_g_user;
                $eWallet_register->balance = $wallet_g_total;
                $eWallet_register->type = 10;
                $eWallet_register->note_orther = 'โบนัสโบนัสขยายธุรกิจ รหัส ' . $value->user_name . 'แนะนำรหัส ' . $value->regis_user_name;
                $eWallet_register->receive_date = now();
                $eWallet_register->receive_time = now();
                $eWallet_register->status = 2;

                DB::table('customers')
                    ->where('user_name', $value->user_name_g)
                    ->update(['ewallet' => $wallet_g_total, 'ewallet_use' => $ewallet_use_total, 'bonus_total' => $bonus_total]);

                DB::table('report_bonus_register')
                    ->where('user_name_g',  $value->user_name_g)
                    ->where('code_bonus', '=', $value->code_bonus)
                    ->where('regis_user_name', '=', $value->regis_user_name)
                    ->where('g', '=', $value->g)
                    ->update(['status' => 'success']);

                $eWallet_register->save();
            } else {
                DB::table('report_bonus_register')
                    ->where('user_name_g',  $value->user_name_g)
                    ->where('code_bonus', '=', $value->code_bonus)
                    ->where('regis_user_name', '=', $value->regis_user_name)
                    ->where('g', '=', $value->g)
                    ->update(['status' => 'success']);
            }
        }


        if ($data->qualification_id == 'VVIP') {

            $data_user_uoposition =  DB::table('customers')
                ->select(
                    'customers.name',
                    'customers.last_name',
                    'bonus_total',
                    'customers.user_name',
                    'customers.upline_id',
                    'customers.introduce_id',
                    'customers.qualification_id',
                    'customers.expire_date',
                    'dataset_qualification.id as qualification_id_fk'
                )
                ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
                ->where('user_name', '=', $data->introduce_id)
                // ->where('dataset_qualification.id', '=', 6)// 4 - 7
                ->get();
            // $data_user =  DB::table('customers')
            //     ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            //     ->where('customers.introduce_id', '=', '1384810')
            //     ->where('dataset_qualification.id', '=', 4)
            //     ->count();//

            // dd($data_user_1,$data_user);


            $i = 0;
            $k = 0;
            // dd($data_user_1);
            //ขึ้น XVVIP แนะนำ 2 VVIP คะแนน 0ว
            foreach ($data_user_uoposition as $value) {
                $i++;
                $data_user =  DB::table('customers')
                    ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
                    ->where('customers.introduce_id', '=', $value->user_name)
                    ->where('dataset_qualification.id', '=', 4)
                    ->count(); //
                // dd($data_user);
                // dd($data_user,$value->qualification_id,$value->qualification_id_fk);
                //$data_user >= 2 and $value->qualification_id != 'XVVIP' and  $value->qualification_id_fk< 5
                if ($data_user >= 200 and $value->qualification_id_fk == 9) { //MD
                    $data_svvip =  DB::table('customers')
                        ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
                        ->where('customers.introduce_id', '=', $value->user_name)
                        ->where('dataset_qualification.id', '=', 6)
                        ->count();
                    if ($data_svvip >= 21 and $value->bonus_total >= 3000000) {

                        $k++;
                        DB::table('customers')
                            ->where('user_name', $value->user_name)
                            ->update(['qualification_id' => 'MD']);
                        DB::table('log_up_vl')->insert([
                            'user_name' => $value->user_name,
                            'introduce_id' => $value->introduce_id,
                            'bonus_total' => $value->bonus_total,
                            'old_lavel' => $data_user->code,
                            'new_lavel' => 'MD',
                            'vvip' => $data_user,
                            'svvip' => $data_svvip,
                            'status' => 'success'
                        ]);
                    }
                }

                if ($data_user >= 150 and  $value->qualification_id_fk == 8) {
                    $data_svvip =  DB::table('customers')
                        ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
                        ->where('customers.introduce_id', '=', $value->user_name)
                        ->where('dataset_qualification.id', '=', 6)
                        ->count();
                    if ($data_svvip >= 13 and $value->bonus_total >= 2000000) {

                        $k++;
                        DB::table('customers')
                            ->where('user_name', $value->user_name)
                            ->update(['qualification_id' => 'ME']);
                        DB::table('log_up_vl')->insert([
                            'user_name' => $value->user_name,
                            'introduce_id' => $value->introduce_id,
                            'bonus_total' => $value->bonus_total,
                            'old_lavel' => $value->qualification_id,
                            'new_lavel' => 'ME',
                            'vvip' => $data_user,
                            'svvip' => $data_svvip,
                            'status' => 'success'
                        ]);
                    }
                }



                if ($data_user >= 100 and  $value->qualification_id_fk == 7) {
                    $data_svvip =  DB::table('customers')
                        ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
                        ->where('customers.introduce_id', '=', $value->user_name)
                        ->where('dataset_qualification.id', '=', 6)
                        ->count();
                    if ($data_svvip >= 7 and $value->bonus_total >= 1000000) {

                        $k++;
                        DB::table('customers')
                            ->where('user_name', $value->user_name)
                            ->update(['qualification_id' => 'MR']);
                        DB::table('log_up_vl')->insert([
                            'user_name' => $value->user_name,
                            'introduce_id' => $value->introduce_id,
                            'bonus_total' => $value->bonus_total,
                            'old_lavel' => $value->qualification_id,
                            'new_lavel' => 'MR',
                            'vvip' => $data_user,
                            'svvip' => $data_svvip,
                            'status' => 'success'
                        ]);
                    }
                }

                if ($data_user >= 60 and  $value->qualification_id_fk == 6) {
                    $data_svvip =  DB::table('customers')
                        ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
                        ->where('customers.introduce_id', '=', $value->user_name)
                        ->where('dataset_qualification.id', '=', 6)
                        ->count();
                    if ($data_svvip >= 3 and $value->bonus_total >= 100000) {

                        $k++;
                        DB::table('customers')
                            ->where('user_name', $value->user_name)
                            ->update(['qualification_id' => 'MG']);
                        DB::table('log_up_vl')->insert([
                            'user_name' => $value->user_name,
                            'introduce_id' => $value->introduce_id,
                            'bonus_total' => $value->bonus_total,
                            'old_lavel' => $value->qualification_id,
                            'new_lavel' => 'MG',
                            'vvip' => $data_user,
                            'svvip' => $data_svvip,
                            'status' => 'success'
                        ]);
                    }
                }

                if ($data_user >= 40 and  $value->qualification_id_fk == 5 and $value->bonus_total >= 100000) {


                    DB::table('customers')
                        ->where('user_name', $value->user_name)
                        ->update(['qualification_id' => 'SVVIP']);

                    $k++;
                    DB::table('log_up_vl')->insert([
                        'user_name' => $value->user_name,
                        'introduce_id' => $value->introduce_id,
                        'bonus_total' => $value->bonus_total,
                        'old_lavel' => $value->qualification_id,
                        'new_lavel' => 'SVVIP',
                        'vvip' => $data_user,
                        'status' => 'success'
                    ]);
                }

                if ($data_user >= 2 and  $value->qualification_id_fk == 4) {

                    $k++;
                    DB::table('customers')
                        ->where('user_name', $value->user_name)
                        ->update(['qualification_id' => 'XVVIP']);
                    DB::table('log_up_vl')->insert([
                        'user_name' => $value->user_name,
                        'introduce_id' => $value->introduce_id,
                        'old_lavel' => $value->qualification_id,
                        'new_lavel' => 'XVVIP',
                        'bonus_total' => $value->bonus_total,
                        'vvip' => $data_user,
                        'status' => 'success'
                    ]);
                }
            }
        }
        $start_month = date('Y-m-d');
        $mt_mount_new = strtotime("+33 Day", strtotime($start_month));

        DB::table('customers')
            ->where('user_name', $data->user_name)
            ->update(['status_runbonus_not_thai' => 'success', 'expire_date' => $mt_mount_new]);
        $rs = ['status' => 'success', 'ms' => 'อัพเดทโบนัสต่างชาติสำเร็จ'];
        return  $rs;
    }
}
