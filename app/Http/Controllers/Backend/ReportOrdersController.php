<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use DataTables;


class ReportOrdersController extends Controller
{


    public function index()
    {


        return view('backend/orders_report/index');
    }

    public function order_report_datable(Request $request)
    {
        $business_location_id = 1;

        $orders = DB::table('db_orders')
            ->select(
                'db_orders.*',
                'db_order_products_list.product_name',
                'db_order_products_list.amt',
                'db_order_products_list.total_pv',
                'db_order_products_list.total_price',
                'customers.id_card',
                'customers_address_card.address',
                'customers_address_card.moo',
                'customers_address_card.soi',
                'customers_address_card.road',
                'district_name as district',
                'province_name as province',
                'tambon_name as tambon',
                'customers_address_card.zipcode',
                'customers.name as c_name',
                'customers.last_name'
            )
            ->leftjoin('db_order_products_list', 'db_order_products_list.code_order', '=', 'db_orders.code_order')
            ->leftjoin('customers', 'db_orders.customers_user_name', '=', 'customers.user_name')
            ->leftjoin('customers_address_card', 'db_orders.customers_user_name', '=', 'customers_address_card.user_name')
            ->leftjoin('address_districts', 'address_districts.district_id', 'customers_address_card.district')
            ->leftjoin('address_provinces', 'address_provinces.province_id', 'customers_address_card.province')
            ->leftjoin('address_tambons', 'address_tambons.tambon_id', 'customers_address_card.tambon')
            ->wherein('db_orders.order_status_id_fk', [4, 5, 6, 7])
            ->when($request->s_date && !$request->e_date, function ($query) use ($request) {
                $query->whereDate('db_orders.created_at', $request->s_date);
            })
            ->when($request->s_date && $request->e_date, function ($query) use ($request) {
                $query->whereDate('db_orders.created_at', '>=', $request->s_date)
                    ->whereDate('db_orders.created_at', '<=', $request->e_date);
            })
            ->when(!$request->s_date && $request->e_date, function ($query) use ($request) {
                $query->whereDate('db_orders.created_at', $request->e_date);
            })
            ->when($request->user_name, function ($query) use ($request) {
                $query->where('db_orders.customers_user_name', $request->user_name);
            })
            ->when($request->code_order, function ($query) use ($request) {
                $query->where('db_orders.code_order', $request->code_order);
            })
            ->when($request->has_shipping, function ($query) {
                $query->where('db_orders.shipping_price', '>', 0);
            })
            ->when($request->payment_type === 'payso', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('db_orders.payment_gateway', 'payso')
                        ->orWhere('db_orders.pay_type', 'payso');
                });
            })
            ->when($request->payment_type === 'ewallet', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('db_orders.pay_type', 'e-wallet')
                        ->orWhereNull('db_orders.pay_type')
                        ->orWhere('db_orders.pay_type', '');
                })->where(function ($subQuery) {
                    $subQuery->whereNull('db_orders.payment_gateway')
                        ->orWhere('db_orders.payment_gateway', '')
                        ->orWhere('db_orders.payment_gateway', '!=', 'payso');
                });
            });

        if ($request->export === 'orders') {
            return $this->exportByOrder($orders);
        }

        // ยอดตามประเภทชำระคิดจากหัวบิล (รวมค่าส่ง) บิลละครั้ง ให้ตรงกับ Excel รายออเดอร์
        $paymentSummary = DB::table('db_orders')
            ->whereIn('id', (clone $orders)->select('db_orders.id'))
            ->select(
                DB::raw("
                    CASE
                        WHEN payment_gateway = 'payso' OR pay_type = 'payso' THEN 'payso'
                        WHEN pay_type = 'e-wallet' OR pay_type IS NULL OR pay_type = '' THEN 'ewallet'
                        ELSE 'other'
                    END as payment_key
                "),
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total_price) as net_total')
            )
            ->groupBy('payment_key')
            ->get()
            ->keyBy('payment_key');

        // รวมจาก db_orders โดยตรง เพราะ join สินค้า/ที่อยู่ทำให้ 1 บิลมีหลายแถว
        $shipping = DB::table('db_orders')
            ->whereIn('id', (clone $orders)->select('db_orders.id'))
            ->selectRaw('COUNT(CASE WHEN shipping_price > 0 THEN 1 END) as order_count, SUM(shipping_price) as total')
            ->first();

        // $orders = DB::table('db_orders')
        //     ->select('db_orders.*', 'dataset_order_status.detail', 'dataset_order_status.css_class')
        //     ->leftjoin('dataset_order_status', 'dataset_order_status.orderstatus_id', '=', 'db_orders.order_status_id_fk')

        //     ->where('dataset_order_status.lang_id', '=', $business_location_id)
        //     ->whereRaw(("case WHEN '{$request->s_date}' != '' and '{$request->e_date}' = ''  THEN  date(db_orders.created_at) = '{$request->s_date}' else 1 END"))
        //     ->whereRaw(("case WHEN '{$request->s_date}' != '' and '{$request->e_date}' != ''  THEN  date(db_orders.created_at) >= '{$request->s_date}' and date(db_orders.created_at) <= '{$request->e_date}'else 1 END"))
        //     ->whereRaw(("case WHEN '{$request->s_date}' = '' and '{$request->e_date}' != ''  THEN  date(db_orders.created_at) = '{$request->e_date}' else 1 END"));
        //     // ->where('db_orders.customers_id_fk', '=', Auth::guard('c_user')->user()->id)
        //     // ->orwhere('db_orders.customers_sent_id_fk', '=', Auth::guard('c_user')->user()->id);
        //     // ->orderby('db_orders.updated_at', 'DESC')
        //     // ->get();
        // // dd($orders);

        // ยอดรวมท้ายตารางต้องรวมทุกแถวที่ค้นเจอ ไม่ใช่เฉพาะหน้าที่แสดง
        $footer = (clone $orders)
            ->select(
                DB::raw('SUM(db_order_products_list.total_price) as total_price'),
                DB::raw('SUM(COALESCE(db_order_products_list.total_pv * db_orders.bonus_percent / 100, 0)) as discount')
            )
            ->first();

        // ต้องเรียงลำดับให้คงที่ ไม่งั้นแบ่งหน้าแล้วแถวซ้ำหรือหายได้
        // ใส่ผ่าน order() เพื่อให้เรียงหลังจากนับจำนวนแถวแล้ว
        $sQuery = Datatables::of($orders)
            ->order(function ($query) {
                $query->orderBy('db_orders.id')->orderBy('db_order_products_list.id');
            });
        return $sQuery

            ->setRowClass('intro-x py-4 h-24 zoom-in')
            ->addColumn('date', function ($row) {
                return date('Y/m/d H:i:s', strtotime($row->created_at));
            })
            ->addColumn('code_order', function ($row) {
                $data =  $row->code_order;

                return $data;
            })

            ->addColumn('payment_type', function ($row) {
                return $this->paymentTypeLabel($row);
            })

            ->addColumn('position', function ($row) {
                return $row->position;

                // $dataset_qualification = DB::table('dataset_qualification')
                //     ->where('code', $row->position)
                //     ->first();

                // if ($dataset_qualification) {
                //     return $dataset_qualification->business_qualifications;
                // } else {
                //     return '-';
                // }
            })

            ->addColumn('name', function ($row) {

                return $row->c_name . ' ' . $row->last_name;
            })


            ->addColumn('product_name', function ($row) {
                return  $row->product_name;
            })

            ->addColumn('amt', function ($row) {
                return  number_format($row->amt);
            })
            ->addColumn('total_pv', function ($row) {
                return  number_format($row->total_pv);
            })

            ->addColumn('total_price', function ($row) {
                return  number_format($row->total_price);
            })

            ->addColumn('discount', function ($row) {
                $discount = $row->total_pv * $row->bonus_percent / 100;
                return  number_format($discount);
            })

            ->addColumn('total', function ($row) {
                $total = $row->total_price - ($row->total_pv * $row->bonus_percent / 100);
                return  number_format($total);
            })
            // ->addColumn('id_card', function ($row) {
            //     $id_card = '';
            //     return  $id_card;
            // })

            ->addColumn('address', function ($row) {
                if ($row->district) {
                    $address = $row->address . ' ม.' . $row->moo . ' ซอย.' . $row->soi . ' ถนน.' . $row->road . ' ต.' . $row->tambon . ' อ.' . $row->district . ' จ.' . $row->province . ' ' . $row->zipcode;
                } else {
                    $address = '';
                }
                return $address;
            })




            //->rawColumns(['detail', 'pv_total', 'date', 'code_order','tracking'])

            ->with('payment_summary', [
                'ewallet' => [
                    'label' => 'หักเงิน eWallet',
                    'order_count' => (int) optional($paymentSummary->get('ewallet'))->order_count,
                    'net_total' => round((float) optional($paymentSummary->get('ewallet'))->net_total, 2),
                ],
                'payso' => [
                    'label' => 'ชำระผ่าน Payment',
                    'order_count' => (int) optional($paymentSummary->get('payso'))->order_count,
                    'net_total' => round((float) optional($paymentSummary->get('payso'))->net_total, 2),
                ],
                'other' => [
                    'label' => 'โอนเงิน',
                    'order_count' => (int) optional($paymentSummary->get('other'))->order_count,
                    'net_total' => round((float) optional($paymentSummary->get('other'))->net_total, 2),
                ],
            ])
            ->with('shipping_summary', [
                'order_count' => (int) $shipping->order_count,
                'total' => round((float) $shipping->total, 2),
            ])
            ->with('footer_totals', [
                'total_price' => round((float) $footer->total_price, 2),
                'discount' => round((float) $footer->discount, 2),
                'total' => round((float) $footer->total_price - (float) $footer->discount, 2),
            ])
            ->make(true);
    }

    // ส่งออกบิลละ 1 แถว ใช้ตัวกรองชุดเดียวกับตาราง
    private function exportByOrder($orders)
    {
        $rows = DB::table('db_orders')
            ->select(
                'db_orders.created_at',
                'db_orders.code_order',
                'db_orders.customers_user_name',
                'db_orders.pay_type',
                'db_orders.payment_gateway',
                'db_orders.sum_price',
                'db_orders.discount',
                'db_orders.shipping_price',
                'db_orders.total_price',
                'customers.name as c_name',
                'customers.last_name'
            )
            ->leftjoin('customers', 'db_orders.customers_user_name', '=', 'customers.user_name')
            ->whereIn('db_orders.id', (clone $orders)->select('db_orders.id'))
            ->orderBy('db_orders.id')
            ->get()
            ->map(function ($row) {
                return [
                    'date' => date('Y/m/d H:i:s', strtotime($row->created_at)),
                    'code_order' => $row->code_order,
                    'user_name' => $row->customers_user_name,
                    'name' => trim($row->c_name . ' ' . $row->last_name),
                    'payment_type' => $this->paymentTypeLabel($row),
                    'sum_price' => (float) $row->sum_price,
                    'discount' => (float) $row->discount,
                    'shipping_price' => (float) $row->shipping_price,
                    'total_price' => (float) $row->total_price,
                ];
            });

        return response()->json(['data' => $rows]);
    }

    private function paymentTypeLabel($row)
    {
        if ($row->payment_gateway == 'payso' || $row->pay_type == 'payso') {
            return 'ชำระผ่าน Payment';
        }

        if ($row->pay_type == 'e-wallet' || empty($row->pay_type)) {
            return 'หักเงิน eWallet';
        }

        return $row->pay_type == 'transfer' ? 'โอนเงิน' : $row->pay_type;
    }
}
