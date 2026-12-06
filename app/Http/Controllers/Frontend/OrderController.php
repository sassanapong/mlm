<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Cart;
use PhpParser\Node\Stmt\Return_;
use Auth;
use App\Services\CategoryAccessService;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->middleware('customer');
    }
    public function index()
    {

        // Cart::session(1)->clear();
        $user = Auth::guard('c_user')->user();


        if (
            in_array($user->qualification_id, ['VVIP', 'STAR', 'MDK_STAR', 'XVVIP', 'SVVIP', 'MG', 'MR', 'ME', 'MD'])
            && !empty($user->expire_date_bonus)
            && strtotime($user->expire_date_bonus) >= strtotime(date('Y-m-d'))
        ) {

            $categories = DB::table('dataset_categories')
                ->whereNotIn('id', [1])
                ->where('lang_id', '=', 1)
                ->where('status', '=', 1)
                ->get();
        } else {
            // ถ้าไม่อยู่ในกลุ่มนั้น
            $categories = DB::table('dataset_categories')
                ->whereNotIn('id', [1, 11])
                ->where('lang_id', '=', 1)
                ->where('status', '=', 1)
                ->get();
        }


        if ($user->qualification_id == 'MC') {
            $categories = DB::table('dataset_categories')
                ->whereIn('id', [2])
                ->where('lang_id', '=', 1)
                ->where('status', '=', 1)
                ->get();
        }

        // หมวดที่ตั้งสิทธิ์ไว้ (รหัสสิทธิ์/ตำแหน่ง/ช่วงเวลา) ซ่อนจากผู้ที่ไม่มีสิทธิ์
        $hidden_categories = CategoryAccessService::hiddenCategoryIds($user);
        $categories = $categories->reject(function ($category) use ($hidden_categories) {
            return in_array((int) $category->id, $hidden_categories);
        })->values();

        return view('frontend/order', compact('categories'));
    }


    public function cancel_order()
    {

        Cart::session(1)->clear();
        return redirect('Order')->withSuccess('ยกเลิกรายการสั่งซื้อเรียบร้อย');
    }

    public static function promotion_pay_one_order()
    {
        $db_order_products_list = DB::table('db_order_products_list')
            ->where('product_name', 'like', '#%') // ขึ้นต้นด้วย #
            ->where('customers_username', Auth::guard('c_user')->user()->user_name)
            ->count();

        return $db_order_products_list > 0;
    }


    public static function product_list($categories = '')
    {

        $check = OrderController::promotion_pay_one_order();


        if (empty($categories)) {

            if (Auth::guard('c_user')->user()->user_name == '1169186') {

                if ($check) {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.*',
                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')

                        ->whereNotIn('products.category_id', [8, 11])

                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products.status', '=', 1)
                        ->where('products_details.product_name', 'not like', '#%')
                        ->where('products_cost.business_location_id', '=', 1)
                        ->orderby('products.id')
                        ->get();
                } else {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.*',
                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')

                        ->whereNotIn('products.category_id', [8, 11])
                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products.status', '=', 1)
                        ->where('products_cost.business_location_id', '=', 1)
                        ->orderby('products.id')
                        ->get();
                }
            } else {

                if ($check) {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.*',
                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')

                        ->where('products.id', '!=', 101)
                        ->whereNotIn('products.category_id', [8, 11])
                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products.status', '=', 1)
                        ->where('products_details.product_name', 'not like', '#%')
                        ->where('products_cost.business_location_id', '=', 1)
                        ->orderby('products.orderby', 'asc')
                        ->get();
                } else {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.*',
                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')

                        ->where('products.id', '!=', 101)
                        ->whereNotIn('products.category_id', [8, 11])
                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products.status', '=', 1)
                        ->where('products_cost.business_location_id', '=', 1)
                        ->orderby('products.orderby', 'asc')
                        ->get();
                }
            }
        } else {

            if (Auth::guard('c_user')->user()->user_name == '1169186') {
                if ($check) {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.img_url',
                            'products_images.product_img',
                            'products_images.image_default',

                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')
                        ->where('products.category_id', '=', $categories)
                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products_details.product_name', 'not like', '#%')
                        ->where('products.status', '=', 1)
                        ->where('products_cost.business_location_id', '=', 1)
                        ->orderby('products.orderby', 'asc')
                        ->get();
                } else {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.img_url',
                            'products_images.product_img',
                            'products_images.image_default',

                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')
                        ->where('products.category_id', '=', $categories)
                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products.status', '=', 1)
                        ->where('products_cost.business_location_id', '=', 1)
                        ->orderby('products.orderby', 'asc')
                        ->get();
                }
            } else {
                if ($check) {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.img_url',
                            'products_images.product_img',
                            'products_images.image_default',

                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')
                        ->where('products.category_id', '=', $categories)
                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products.status', '=', 1)
                        ->where('products_cost.business_location_id', '=', 1)
                        ->where('products.id', '!=', 101)
                        ->where('products_details.product_name', 'not like', '#%')
                        ->orderby('products.orderby', 'asc')
                        ->get();
                } else {
                    $product = DB::table('products')
                        ->select(
                            'products.id as products_id',
                            'products_details.*',
                            'products_images.img_url',
                            'products_images.product_img',
                            'products_images.image_default',

                            'products_cost.*',
                            'dataset_currency.*',
                        )
                        ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
                        ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
                        ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
                        ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')
                        ->where('products.category_id', '=', $categories)
                        ->where('products_images.image_default', '=', 1)
                        ->where('products_details.lang_id', '=', 1)
                        ->where('products.status', '=', 1)
                        ->where('products_cost.business_location_id', '=', 1)
                        ->where('products.id', '!=', 101)
                        ->orderby('products.orderby', 'asc')
                        ->get();
                }
            }
        }


        //->Paginate(4);
        //dd($product);

        // ตัดสินค้าในหมวดที่ผู้ใช้ไม่มีสิทธิ์เห็น
        $hidden_categories = CategoryAccessService::hiddenCategoryIds(Auth::guard('c_user')->user());
        if ($hidden_categories) {
            $hidden_products = DB::table('products')->whereIn('category_id', $hidden_categories)->pluck('id')->all();
            $product = $product->reject(function ($item) use ($hidden_products) {
                return in_array($item->products_id, $hidden_products);
            })->values();
        }

        $data = array(
            'product' => $product
        );
        return $data;
    }
    public static function get_product(Request $rs)
    {
        $product = DB::table('products')
            ->select(
                'products.id as products_id',
                'products_details.*',
                'products_images.*',
                'products_cost.*',
                'dataset_currency.*',
            )
            ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
            ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
            ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
            ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')
            ->where('products.id', '=', $rs->product_id)
            ->where('products_images.image_default', '=', 1)
            ->where('products_details.lang_id', '=', 1)
            ->where('products.status', '=', 1)
            ->where('products_cost.business_location_id', '=', 1)
            ->first();

        if ($product && CategoryAccessService::validateItems(Auth::guard('c_user')->user(), [$product->products_id => 0]) !== null) {
            $product = null;
        }

        $data = array(
            'product' => $product
        );
        return $data;
    }

    public function product_list_ajax(Request $request)
    {
        $categoryId = $request->category_id;
        $keyword = trim((string) $request->keyword);
        $products = collect(OrderController::product_list($categoryId)['product']);

        if ($keyword !== '') {
            $products = $products->filter(function ($product) use ($keyword) {
                return mb_stripos($product->product_name, $keyword) !== false;
            })->values();
        }

        return [
            'status' => 'success',
            'products' => $products->map(function ($product) {
                return [
                    'products_id' => $product->products_id,
                    'product_name' => $product->product_name,
                    'image_url' => asset($product->img_url . $product->product_img),
                ];
            })->values(),
        ];
    }


    public function add_cart(Request $rs)
    {


        $product = DB::table('products')
            ->select(
                'products.id as products_id',
                'products_details.*',
                'products_images.*',
                'products_cost.*',
                'dataset_currency.*',
                'dataset_product_unit.product_unit as product_unit_name',
                'dataset_product_unit.id as product_unit_id'

            )
            ->leftjoin('products_details', 'products.id', '=', 'products_details.product_id_fk')
            ->leftjoin('products_images', 'products.id', '=', 'products_images.product_id_fk')
            ->leftjoin('products_cost', 'products.id', '=', 'products_cost.product_id_fk')
            ->leftjoin('dataset_currency', 'dataset_currency.id', '=', 'products_cost.currency_id')
            ->leftjoin('dataset_product_unit', 'dataset_product_unit.product_unit_id', '=', 'products.unit_id')
            ->where('products.id', '=', $rs->id)
            ->where('products_images.image_default', '=', 1)
            ->where('products_details.lang_id', '=', 1)
            ->where('products.status', '=', 1)
            ->where('products_cost.business_location_id', '=', 1)
            ->first();


        if ($product) {
            // เช็คสิทธิ์หมวดสินค้า + จำนวนที่ซื้อได้ต่อท่าน (รวมที่อยู่ในตะกร้าแล้ว)
            $items = CategoryAccessService::cartItems();
            $items[$product->products_id] = ($items[$product->products_id] ?? 0) + (int) $rs->quantity;
            $category_error = CategoryAccessService::validateItems(Auth::guard('c_user')->user(), $items);
            if ($category_error) {
                return ['status' => 'fail', 'ms' => $category_error];
            }

            // โปรอัพ STAR (products.promo_type): ตำแหน่งผู้ซื้อ / ห้ามปนสินค้าอื่น / ซื้อ 1 ครั้ง (MB-VVIP) (เช็คซ้ำตอนยืนยันซื้อที่ ConfirmCartController)
            $promo_error = \App\Services\PromoRightService::checkItems(Auth::guard('c_user')->user(), $items);
            if ($promo_error) {
                return ['status' => 'fail', 'ms' => $promo_error];
            }

            // โปรสินค้า $ : ซื้อได้ท่านละ 1 ชิ้น และ 1 ครั้งเท่านั้น (เช็คซ้ำตอนยืนยันซื้อที่ ConfirmCartController)
            if (strpos((string) $product->product_name, '$') === 0) {
                if ($items[$product->products_id] > 1) {
                    return ['status' => 'fail', 'ms' => 'ไม่สามารถซื้อโปรโมชั่นนี้เกิน 1 ชิ้นได้'];
                }

                $bought_pro = DB::table('db_order_products_list as l')
                    ->join('db_orders as o', 'o.code_order', '=', 'l.code_order')
                    ->where('l.product_name', 'like', '$%')
                    ->where('l.customers_username', Auth::guard('c_user')->user()->user_name)
                    ->whereIn('o.order_status_id_fk', [4, 5, 6, 7])
                    ->whereNull('o.deleted_at')
                    ->whereNull('l.deleted_at')
                    ->count();

                if ($bought_pro > 0) {
                    return ['status' => 'fail', 'ms' => 'สามารถซื้อโปรโมชั่นนี้ได้ 1 ครั้งเท่านั้น'];
                }
            }

            Cart::session(1)->add(array(
                'id' => $product->products_id, // inique row ID
                'name' => $product->product_name,
                'price' => $product->member_price,
                'quantity' => $rs->quantity,
                'attributes' => array(
                    'pv' => $product->pv,
                    'img' => asset($product->img_url . '' . $product->product_img),
                    'product_unit_id' => $product->product_unit_id,
                    'product_unit_name' => $product->product_unit_name,
                    'descriptions' => $product->descriptions,
                    // 'promotion_id' => $rs->id,
                    'detail' => '',
                    // 'category_id' => $product->category_id,
                ),
            ));

            $getTotalQuantity = Cart::session(1)->getTotalQuantity();

            // $item = Cart::session($request->type)->getContent();
            $data = ['status' => 'success', 'qty' => $getTotalQuantity];
        } else {
            $data = ['status' => 'fail', 'ms' => 'ไม่พบสินค้าในระบบกรุณาทำรยการไหม่อีกครั้ง'];
        }


        return $data;
    }

    public function cart()
    {


        $cartCollection = Cart::session(1)->getContent();
        $data = $cartCollection->toArray();

        $check = false;
        $check_pro_2 = true;
        $check_pro_2_ms = '';
        $quantity = Cart::session(1)->getTotalQuantity();

        if ($quantity  == 0) {
            return redirect('Order')->withWarning('ไม่มีสินค้าในตะกร้าสินค้า กรุณาเลือกสินค้า');
        }

        $all_bonus = 0;
        $category_ids = [];
        if ($data) {

            foreach ($data as $value) {
                $product_check = DB::table('products')
                    ->select(
                        'wallet',
                        'category_id'
                    )
                    ->where('id', $value['id'])

                    ->first();

                $category_ids[] = $product_check->category_id;

                // if ($product_check->category_id == 3 ||  $quantity >= 20) {
                //     $all_bonus = 1;
                // }
            }


            foreach ($data as $value) {
                $pv[] = $value['quantity'] * $value['attributes']['pv'];

                //$all_bonus = 0;//ไม่ได้
                //$all_bonus = 1;//ได้ทั้งหมด


                $product_shipping = DB::table('products_cost')
                    ->where('product_id_fk', $value['id'])
                    ->where('status_shipping', 'Y')
                    ->first();


                $product = DB::table('products')
                    ->select(
                        'wallet',
                        'category_id'
                    )
                    ->where('id', $value['id'])
                    ->where('wallet', '>', 0)
                    ->first();



                if ($product) {
                    $all_bonus = 1;
                    $wallet_arr[] = $product->wallet * $value['quantity'];
                } else {
                    $wallet_arr[] = 0;
                }



                $products_details = DB::table('products_details')
                    ->select(
                        'id',
                    )
                    ->where('product_id_fk', $value['id'])
                    ->where('products_details.product_name', 'like', '#%')
                    ->first();




                if ($products_details) {
                    $check = OrderController::promotion_pay_one_order();

                    $check_promotion_more_than_one_arr[] = 1;
                    $check_promotion_more_than_one_amt_arr[] = $value['quantity'];
                } else {
                    $check_promotion_more_than_one_arr[] = 0;
                    $check_promotion_more_than_one_amt_arr[] = 0;
                }


                $products_detail_pro2 = DB::table('products_details')
                    ->select(
                        'id',
                    )
                    ->where('product_id_fk', $value['id'])
                    ->where('products_details.product_name', 'like', '$%')
                    ->first();

                if ($products_detail_pro2) {
                    $amt_pro2[] = $value['quantity'];
                } else {
                    $amt_pro2[] = 0;
                }




                if ($product_shipping) {
                    //$pv_shipping_arr[] = $value['quantity'] * $product_shipping->pv;
                    $pv_shipping_arr[] = $value['quantity'] * 20;
                } else {
                    $pv_shipping_arr[] = 0;
                }
            }

            $category_ids = array_unique($category_ids);

            $has13 = in_array(13, $category_ids);

            if ($has13 && count($category_ids) > 1) {
                $can_buy = false; // มี 13 ปนกับตัวอื่น
                $disable_bonus_13 = true;
            } else {
                if ($has13) {
                    $disable_bonus_13 = true; // มี 13 อยู่ในตะกร้า
                } else {
                    $disable_bonus_13 = false; // ไม่มี 13 อยู่ในตะกร้า
                }
                $can_buy = true;  // ไม่มี 13 หรือมีแค่ 13 อย่างเดียว
            }



            $pv_shipping = array_sum($pv_shipping_arr);

            $pv_total = array_sum($pv);
            $check_promotion_more_than_one = array_sum($check_promotion_more_than_one_arr);
            $check_promotion_more_than_one_amt = array_sum($check_promotion_more_than_one_amt_arr);
            $amt_pro2 = array_sum($amt_pro2);
            if ($amt_pro2 > 1) {
                $check_pro_2 = false;
                $check_pro_2_ms = 'ไม่สามารถซื้อโปรโมชั่นนี้มากกว่า 1 ชิ้นได้';
            }
        } else {
            $pv_total = 0;
            $pv_shipping = 0;
            $check_promotion_more_than_one = 0;
            $check_promotion_more_than_one_amt = 0;
            $amt_pro2 = 0;
        }



        $data_user =  DB::table('customers')
            ->select('dataset_qualification.business_qualifications as qualification_name', 'dataset_qualification.bonus')
            ->leftjoin('dataset_qualification', 'dataset_qualification.code', '=', 'customers.qualification_id')
            ->where('user_name', '=', Auth::guard('c_user')->user()->user_name)
            ->first();


        // if ($all_bonus == 1) {
        // $discount = floor($pv_total * 260 / 100);
        // $p_bonus = 260;
        // $shipping = 0;
        // } else {
        // $discount = floor($pv_total * 130 / 100);

        // $p_bonus = 130;
        $shipping = \App\Http\Controllers\Frontend\ShippingController::fc_shipping($pv_shipping);
        // }
        $wallet_discount = array_sum($wallet_arr);
        $discount = 0;
        $p_bonus = 0;

        // if ($disable_bonus_13) {
        //     $discount = 0;
        //     $p_bonus = 0;
        // }

        $price = Cart::session(1)->getTotal();


        $price_total = number_format($price + $shipping, 2);

        $price_total = $price + $shipping - $discount;


        $bill = array(
            'price_total' => $price_total,
            'shipping' => $shipping,
            'pv_total' => $pv_total,
            'data' => $data,
            'bonus' =>  $p_bonus,
            'discount' => $discount,
            'position' => $data_user->qualification_name,
            'quantity' => $quantity,

            'wallet' => $wallet_discount,
            'status' => 'success',

        );

        $category_error = CategoryAccessService::validateItems(Auth::guard('c_user')->user(), CategoryAccessService::cartItems());
        if ($category_error) {
            return view('frontend/cart', compact(
                'bill',
                'check_pro_2',
                'check',
                'amt_pro2',
                'check_pro_2_ms',
                'check_promotion_more_than_one',
                'check_promotion_more_than_one_amt'
            ))->withError($category_error);
        }

        if (!$can_buy) {

            return view('frontend/cart', compact(
                'bill',
                'check_pro_2',
                'check',
                'amt_pro2',
                'check_pro_2_ms',
                'check_promotion_more_than_one',
                'check_promotion_more_than_one_amt'
            ))->withError('ไม่สามารถซื้อสินค้ากลุ่ม โปรฯท่องเที่ยว รวมกับสินค้าอื่นได้ กรุณาแยกออเดอร์');
        } else {
            return view('frontend/cart', compact(
                'bill',
                'check_pro_2',
                'check',
                'amt_pro2',
                'check_pro_2_ms',
                'check_promotion_more_than_one',
                'check_promotion_more_than_one_amt'
            ));
        }
    }

    public function cart_delete(Request $request)
    {
        //dd($request->all());
        Cart::session(1)->remove($request->data_id);
        return redirect('cart')->withSuccess('Deleted Success');
    }




    public function quantity_change(Request $request)
    {
        if ($request->product_id) {
            $items = CategoryAccessService::cartItems();
            $items[$request->product_id] = (int) $request->productQty;
            $category_error = CategoryAccessService::validateItems(Auth::guard('c_user')->user(), $items);
            if ($category_error) {
                return redirect('cart')->withError($category_error);
            }

            Cart::session(1)->update($request->product_id, array(
                'quantity' => array(
                    'relative' => false,
                    'value' => $request->productQty,
                ),
            ));
            return redirect('cart')->withSuccess('แก้ไขจำนวนสำเร็จ');
        } else {
            return redirect('cart')->withError('ไม่สามารถแก้ไขจำนวนสินค้าได้');
        }
    }





    // ประวัติการสั่งซื้อ
    public function order_history()
    {
        return view('frontend/order-history');
    }

    // รายละเอียดของ ออเดอร์
    public function order_detail($code_order)
    {

        $orders_detail = DB::table('db_orders')
            ->select(

                'customers.user_name',
                'customers.name',
                'customers.last_name',
                'dataset_order_status.detail',
                'dataset_order_status.css_class',
                'db_orders.*',
            )
            ->leftjoin('customers', 'customers.id', 'db_orders.customers_id_fk')
            ->leftjoin('dataset_order_status', 'dataset_order_status.orderstatus_id', 'db_orders.order_status_id_fk')
            ->where('code_order', $code_order)
            ->get()

            ->map(function ($item) use ($code_order) {
                $item->address = DB::table('db_orders')
                    ->select(
                        'house_no',
                        'house_name',
                        'moo',
                        'soi',
                        'road',
                        'district_name as district',
                        'province_name as province',
                        'tambon_name as tambon',
                        'db_orders.zipcode',
                        'email',
                        'tel',
                    )
                    ->leftjoin('address_districts', 'address_districts.district_id', 'db_orders.district_id')
                    ->leftjoin('address_provinces', 'address_provinces.province_id', 'db_orders.province_id')
                    ->leftjoin('address_tambons', 'address_tambons.tambon_id', 'db_orders.tambon_id')
                    ->GroupBy('house_no')
                    ->where('code_order', $code_order)
                    ->get();
                return $item;
            })

            // เอาข้อมูลสินค้าที่อยู่ในรายการ order
            ->map(function ($item) use ($code_order) {
                $item->product_detail = DB::table('db_order_products_list')
                    ->leftjoin('products_details', 'products_details.product_id_fk', 'db_order_products_list.product_id_fk')
                    ->leftjoin('products_images', 'products_images.product_id_fk', 'db_order_products_list.product_id_fk')
                    ->where('products_details.lang_id', 1)
                    ->where('code_order', $code_order)
                    ->GroupBy('products_details.product_name')
                    ->get();
                return $item;
            });

        // dd($orders_detail);

        if (count($orders_detail) <= 0) {
            return redirect('order_history')->withWarning('ไม่มีข้อมูลการสั่งซื้อเลขบิลนี้');
        }

        // ออเดอร์ SalePage: เห็นได้เฉพาะแม่ทีมเจ้าของออเดอร์ (มีชื่อ/เบอร์ผู้ซื้อ) และใช้รูปเซตของเซลเพจแทนรูปสินค้าในแคตตาล็อก
        $o = $orders_detail[0];
        if (($o->order_source ?? null) === 'salepage') {
            $me = Auth::guard('c_user')->user();
            if (!$me || (string) $o->ref_user_name !== (string) $me->user_name) {
                return redirect('order_history')->withWarning('ไม่มีข้อมูลการสั่งซื้อเลขบิลนี้');
            }
            $offer = DB::table('salepage_offers')->select('name', 'image')->where('id', $o->salepage_offer_id)->first();
            $snap = json_decode((string) $o->offer_snapshot, true) ?: [];
            $o->sp = (object) [
                'page' => $snap['page']['name'] ?? '-',
                'offer' => $offer ? $offer->name : ($snap['offer']['name'] ?? '-'),
                'link_ref' => $snap['link_ref'] ?? null,
                'ref_by_phone' => !empty($snap['ref_by_phone']),
                'ship_mode' => $snap['offer']['ship_mode'] ?? null,
            ];
            foreach ($o->product_detail as $row) {
                $row->sp_image = $offer && $offer->image ? $offer->image : null;
                $row->sp_offer = $offer ? $offer->name : null;
            }
        }

        return view('frontend/order-detail', compact('orders_detail'));
    }
}
