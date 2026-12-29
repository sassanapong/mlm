<?php

Route::get('/config-cache', function () {
  $exitCode = Artisan::call('cache:clear');
  $exitCode = Artisan::call('config:clear');
  $exitCode = Artisan::call('view:clear');


  // $exitCode = Artisan::call('config:cache');
  return back();
});



// SalePage (ผู้ซื้อไม่ต้องล็อกอิน) — MOCKUP
// เช็คพัสดุสาธารณะ (ไม่ต้องล็อกอิน) — ต้องกรอกเลขออเดอร์ + เบอร์โทรที่ตรงกัน, จำกัดความถี่ + ล็อกชั่วคราวเมื่อกรอกผิดซ้ำ
Route::get('track-order', 'Frontend\SalePagePublicController@trackPage')->name('salepage.track')->middleware(['salepage.open', 'throttle:sp-view']);
Route::post('track-order', 'Frontend\SalePagePublicController@trackCheck')->name('salepage.track.check')->middleware(['salepage.open', 'throttle:sp-track']);
Route::get('sp/{slug}', 'Frontend\SalePagePublicController@show')->name('salepage.show')->middleware(['salepage.open', 'throttle:sp-view']);
Route::get('sp/{slug}/checkout', 'Frontend\SalePagePublicController@checkout')->name('salepage.checkout')->middleware(['salepage.open', 'throttle:sp-view']);
Route::post('sp/{slug}/order', 'Frontend\SalePagePublicController@order')->name('salepage.order')->middleware(['salepage.open', 'throttle:sp-order']);
Route::get('sp/{slug}/done/{code}', 'Frontend\SalePagePublicController@done')->name('salepage.done')->middleware('signed');

Route::get('/', function () {

  if (Auth::guard('c_user')->check()) {

    return redirect('home');
  } else {

    return view('frontend/login');
  }
});

Route::get('login', function () {
  if (Auth::guard('c_user')->check()) {
    return redirect('home');
  } else {
    return view('frontend/login');
  }
});

Route::get('Policy', function () {

  return view('frontend/Policy');
});


Route::get('logout', function () {
  Auth::guard('c_user')->logout();
  Auth::guard('admin')->logout();
  //Session::flush();
  return redirect('/');
})->name('logout');


Route::get('lang/change', 'Frontend\HomeController@change')->name('changeLang');

Route::post('login', 'Frontend\LoginController@login')->name('login')
  ->middleware('prevent-repeated-clicks');
Route::post('admin_login', 'Frontend\LoginController@admin_login')->name('admin_login');


Route::get('tree', 'Frontend\TreeController@index')->name('tree');
Route::get('modal_tree', 'Frontend\TreeController@modal_tree')->name('modal_tree');
Route::post('tree_view', 'Frontend\TreeController@index')->name('tree_view');
Route::post('tree', 'Frontend\TreeController@index_post')->name('tree');


Route::get('tree_uni', 'Frontend\TreeUniController@index')->name('tree_uni');
Route::get('modal_tree_uni', 'Frontend\TreeUniController@modal_tree')->name('modal_tree_uni');
Route::post('tree_uni_view', 'Frontend\TreeUniController@index')->name('tree_uni_view');
Route::post('tree_uni', 'Frontend\TreeUniController@index_post')->name('tree_uni');



Route::get('RunError', 'Frontend\FC\RunErrorController@index')->name('RunError');
Route::get('home', 'Frontend\HomeController@index')->name('home');
Route::post('acceptTerms', 'Frontend\HomeController@acceptTerms')->name('acceptTerms');

// BEGIN หน้า Regisert
Route::get('register/{upline_id?}/{type?}', 'Frontend\RegisterController@index')->name('register');

Route::get('check_sponser', 'Frontend\RegisterController@check_sponser')->name('check_sponser');
Route::get('check_register_dup', 'Frontend\RegisterController@check_register_dup')->name('check_register_dup')->middleware('throttle:60,1');

Route::post('store_register', 'Frontend\RegisterController@store_register')->name('store_register')
  ->middleware('prevent-repeated-clicks');

Route::post('pv', 'Frontend\RegisterController@pv')->name('pv');
// END หน้า Regisert

// BEGIN หน้า upgradePosition
Route::get('upgradePosition', 'Frontend\PositionController@index')->name('upgradePosition');
// END หน้า upgradePosition

// BEGIN หน้า Workline
Route::get('Workline', 'Frontend\WorklineController@index')->name('Workline');
Route::get('Workline/{user_name?}/{lv?}', 'Frontend\WorklineController@index')->name('Workline');
Route::get('Workline_datatable', 'Frontend\WorklineController@datatable')->name('Workline_datatable');
// END หน้า Workline

// BEGIN หน้า Profile
Route::get('editprofile', 'Frontend\ProfileController@edit_profile')->name('editprofile');
Route::get('editprofileimg', 'Frontend\ProfileController@editprofileimg')->name('editprofileimg');

Route::post('update_img_profile', 'Frontend\ProfileController@update_img_profile')->name('update_img_profile');




Route::post('change_password', 'Frontend\ProfileController@change_password')->name('change_password');
Route::post('update_customers_info', 'Frontend\ProfileController@update_customers_info')->name('update_customers_info');
Route::post('update_same_address', 'Frontend\ProfileController@update_same_address')->name('update_same_address');
Route::post('cerate_info_bank_last', 'Frontend\ProfileController@cerate_info_bank_last')->name('cerate_info_bank_last');
Route::post('form_update_info_card', 'Frontend\ProfileController@form_update_info_card')->name('form_update_info_card');

// BEGIN API Address
Route::get('/getProvince', 'Frontend\AddressController@getProvince')->name('getProvince');
Route::get('/getDistrict', 'Frontend\AddressController@getDistrict')->name('getDistrict');
Route::get('/getTambon', 'Frontend\AddressController@getTambon')->name('getTambon');
Route::get('/getZipcode', 'Frontend\AddressController@getZipcode')->name('getZipcode');
// END API Address

// END หน้า Profile


// BEGIN หน้า Order
Route::get('Order', 'Frontend\OrderController@index')->name('Order');
Route::get('order_products', 'Frontend\OrderController@product_list_ajax')->name('order_products');
Route::get('add_cart', 'Frontend\OrderController@add_cart')->name('add_cart');

Route::get('order_history', 'Frontend\OrderHistoryController@index')->name('order_history');

Route::get('history_datable', 'Frontend\OrderHistoryController@history_datable')->name('history_datable');
Route::get('order_detail/{code_order}', 'Frontend\OrderController@order_detail')->name('order_detail');


Route::get('cart', 'Frontend\OrderController@cart')->name('cart');
Route::post('cart_delete', 'Frontend\OrderController@cart_delete')->name('cart_delete');
Route::get('get_product', 'Frontend\OrderController@get_product')->name('get_product');
Route::post('quantity_change', 'Frontend\OrderController@quantity_change')->name('quantity_change');
Route::get('cancel_order', 'Frontend\OrderController@cancel_order')->name('cancel_order');

Route::get('confirm_cart', 'Frontend\ConfirmCartController@index')->name('confirm_cart');

Route::post('check_custome_unline', 'Frontend\ConfirmCartController@check_custome_unline')->name('check_custome_unline');

Route::post('payment_submit', 'Frontend\ConfirmCartController@payment_submit')->name('payment_submit')
  ->middleware('prevent-repeated-clicks');


Route::post('search', 'Frontend\TreeController@search')->name('search');
Route::post('under_a', 'Frontend\TreeController@under_a')->name('under_a');
Route::post('under_b', 'Frontend\TreeController@under_b')->name('under_b');

Route::post('search_uni', 'Frontend\TreeUniController@search')->name('search_uni');
Route::post('under_a_uni', 'Frontend\TreeUniController@under_a')->name('under_a_uni');
Route::post('under_b_uni', 'Frontend\TreeUniController@under_b')->name('under_b_uni');
Route::get('home_check_customer_id_uni', 'Frontend\TreeUniController@home_check_customer_id')->name('home_check_customer_id_uni');

Route::get('home_check_customer_id', 'Frontend\TreeController@home_check_customer_id')->name('home_check_customer_id');


// BEGIN สมัครสมาชิกผ่านลิงก์ (wizard + ชำระเงิน PaySo) ไม่ต้อง login
Route::get('join/result/{token?}', 'Frontend\PublicRegisterController@result')->name('join.result');
Route::get('join/status/{token}', 'Frontend\PublicRegisterController@status')->name('join.status');
Route::get('join/check-sponsor', 'Frontend\PublicRegisterController@checkSponsor')->name('join.check_sponsor');
Route::post('join/validate', 'Frontend\PublicRegisterController@validateStepAjax')->name('join.validate');
Route::post('join/quote', 'Frontend\PublicRegisterController@quote')->name('join.quote');
Route::post('join/submit', 'Frontend\PublicRegisterController@submit')->name('join.submit')
  ->middleware('prevent-repeated-clicks');
Route::get('join/{sponsor?}/{type?}', 'Frontend\PublicRegisterController@index')->name('join');
// END สมัครสมาชิกผ่านลิงก์

// SalePage: สมาชิกตั้งข้อมูลติดต่อผู้แชร์
Route::get('salepage_affiliate', 'Frontend\SalePageAffiliateController@index')->name('salepage_affiliate')->middleware('salepage.open');
Route::get('salepage_track', 'Frontend\SalePageAffiliateController@track')->name('salepage_track')->middleware('salepage.open');
Route::get('salepage_affiliate/check', 'Frontend\SalePageAffiliateController@check')->name('salepage_affiliate.check')->middleware(['salepage.open', 'throttle:30,1']);
Route::get('salepage_affiliate/qr/{id}', 'Frontend\SalePageAffiliateController@qr')->name('salepage_affiliate.qr')->middleware('salepage.open');
Route::post('salepage_affiliate', 'Frontend\SalePageAffiliateController@save')->name('salepage_affiliate.save')->middleware('salepage.open');

Route::get('RegisterUrlSetting', 'Frontend\RegisterUrlController@index')->name('RegisterUrlSetting');
Route::get('RegisterUrl/{user_name?}', 'Frontend\RegisterUrlController@register_url')->name('RegisterUrl');
Route::post('url_store_register', 'Frontend\RegisterUrlController@store_register')->name('url_store_register')
  ->middleware('prevent-repeated-clicks');
// END หน้า Order

// BEGIN หน้าLearning
Route::get('Learning', 'Frontend\LearningController@index')->name('Learning');
Route::get('search_lrn', 'Frontend\LearningController@search_lrn')->name('search_lrn');
Route::get('learning_detail/{id}', 'Frontend\LearningController@learning_detail')->name('learning_detail');
Route::get('ct', 'Frontend\LearningController@ct')->name('ct');
Route::get('search_ct', 'Frontend\LearningController@search_ct')->name('search_ct');
Route::get('ct_detail/{id}', 'Frontend\LearningController@ct_detail')->name('ct_detail');

// END หน้า Learning

// BEGIN หน้า Contact
Route::get('Contact', 'Frontend\ContactController@index')->name('Contact');
Route::post('store_report_issue', 'Frontend\ContactController@store_report_issue')->name('store_report_issue')
  ->middleware('prevent-repeated-clicks');
Route::post('store_promotion_help', 'Frontend\ContactController@store_promotion_help')->name('store_promotion_help')
  ->middleware('prevent-repeated-clicks');

// END หน้า Contact


// BEGIN หน้า JP
Route::get('jp_clarify', 'Frontend\JPController@jp_clarify')->name('jp_clarify');
Route::post('jang_pv_cash_back', 'Frontend\JPController@jang_pv_cash_back')->name('jang_pv_cash_back')
  ->middleware('prevent-repeated-clicks'); //cash_back
Route::post('jang_pv_active', 'Frontend\JPController@jang_pv_active')->name('jang_pv_active')
  ->middleware('prevent-repeated-clicks');

Route::post('tranfer_pv', 'Frontend\JPController@tranfer_pv')->name('tranfer_pv')
  ->middleware('prevent-repeated-clicks');
Route::post('jang_pv_upgrad', 'Frontend\JPController@jang_pv_upgrad')->name('jang_pv_upgrad')
  ->middleware('prevent-repeated-clicks');

Route::get('jp_transfer', 'Frontend\JPController@jp_transfer')->name('jp_transfer');
Route::get('jangpv_datatable', 'Frontend\JPController@datatable')->name('jangpv_datatable');

Route::get('checkcustomer_upline_upgrad', 'Frontend\JPController@checkcustomer_upline_upgrad')->name('checkcustomer_upline_upgrad');

// สิทธิ์โปรอัพ STAR (ซื้อโฮเก็บไว้ แล้วใช้ให้ลูกทีมสายตรง)
Route::get('checkcustomer_promo_right', 'Frontend\JPController@checkcustomer_promo_right')->name('checkcustomer_promo_right');
Route::post('use_promo_right', 'Frontend\JPController@use_promo_right')->name('use_promo_right')
  ->middleware('prevent-repeated-clicks');
Route::post('take_promo_right_pv', 'Frontend\JPController@take_promo_right_pv')->name('take_promo_right_pv')
  ->middleware('prevent-repeated-clicks');



// END หน้า JP

// BEGIN หน้า eWallet
Route::get('eWallet_history', 'Frontend\eWalletController@eWallet_history')->name('eWallet_history');
Route::get('eWallet_history/front_end_get_ewallet', 'Frontend\eWalletController@front_end_get_ewallet')->name('front_end_get_ewallet');


Route::get('eWallet-TranferHistory/{status?}', 'Frontend\eWallet_tranferController@index')->name('eWallet-TranferHistory');
Route::get('TranferHistoryDetail/{code?}', 'Frontend\eWallet_tranferController@TranferHistory')->name('TranferHistoryDetail');
Route::get('eWallet_TranferHistory_table', 'Frontend\eWallet_tranferController@eWallet_TranferHistory_table')->name('eWallet_TranferHistory_table');


// END หน้า  eWallet


// BEGIN หน้า Bonus
Route::get('bonus_all', 'Frontend\BonusController@bonus_all')->name('bonus_all');
Route::get('bonus-ws', 'Frontend\BonusController@bonusws')->name('bonus-ws');
Route::get('reportsws', 'Frontend\BonusController@reportsws')->name('reportsws');


Route::get('bonus7', 'Frontend\BonusController@bonus7')->name('bonus7');
Route::get('bonus8', 'Frontend\BonusController@bonus8')->name('bonus8');
Route::get('bonus9', 'Frontend\BonusController@bonus9')->name('bonus9');
Route::get('bonus_star_recash', 'Frontend\BonusController@bonus_star_recash')->name('bonus_star_recash');
Route::get('bonus_es', 'Frontend\BonusController@bonus_es')->name('bonus_es');
Route::get('bonus_es_datatable', 'Frontend\BonusController@bonus_es_datatable')->name('bonus_es_datatable');


Route::get('bonus_all_sale', 'Frontend\BonusAllSaleController@index')->name('bonus_all_sale');


Route::get('bonus7_datatable', 'Frontend\BonusController@bonus7_datatable')->name('bonus7_datatable');
Route::get('bonus8_datatable', 'Frontend\BonusController@bonus8_datatable')->name('bonus8_datatable');
Route::get('bonus99_datatable', 'Frontend\BonusController@bonus99_datatable')->name('bonus99_datatable');
Route::get('bonus_star_recash_datatable', 'Frontend\BonusController@bonus_star_recash_datatable')->name('bonus_star_recash_datatable');

Route::get('bonusws_datatable', 'Frontend\BonusController@bonusws_datatable')->name('bonusws_datatable');
Route::get('reportsws_datatable', 'Frontend\BonusController@reportsws_datatable')->name('reportsws_datatable');
Route::get('bonus_fastStart', 'Frontend\BonusController@bonus_fastStart')->name('bonus_fastStart');
Route::get('bonus_team', 'Frontend\BonusController@bonus_team')->name('bonus_team');
Route::get('bonus_discount', 'Frontend\BonusController@bonus_discount')->name('bonus_discount');
Route::get('bonus_matching', 'Frontend\BonusController@bonus_matching')->name('bonus_matching');
Route::get('bonus_history', 'Frontend\BonusController@bonus_history')->name('bonus_history');
// END หน้า  Bonus

// BEGIN หน้า News
Route::get('news_detail/{id}', 'Frontend\NewsController@news_detail')->name('news_detail');
// END หน้า  News

// BEGIN eWallet deposit
Route::post('home/deposit/', 'Frontend\eWalletController@deposit')->name('deposit')
  ->middleware('prevent-repeated-clicks');
Route::post('wallet/deposit/payso/create', 'Frontend\PaySoWalletController@create')->name('wallet.deposit.payso.create')
  ->middleware('prevent-repeated-clicks');
Route::post('wallet/deposit/payso/check', 'Frontend\PaySoWalletController@checkStatus')->name('wallet.deposit.payso.check')
  ->middleware('prevent-repeated-clicks');
Route::get('payment/payso/return', 'Frontend\PaySoWalletController@paysoReturn')->name('wallet.deposit.payso.return');
Route::get('payment/payso/order/return', 'Frontend\PaySoOrderController@paysoReturn')->name('order.payso.return');
// BEGIN eWallet deposit

// BEGIN eWallet transfer
Route::post('home/transfer/', 'Frontend\eWalletController@transfer')->name('frontendtransfer')
  ->middleware('prevent-repeated-clicks');
Route::post('/checkcustomer', 'Frontend\eWalletController@checkcustomer')->name('checkcustomer');
Route::get('checkcustomer_upline', 'Frontend\eWalletController@checkcustomer_upline')->name('checkcustomer_upline');
Route::get('checkcustomer_upline_tranfer_pv', 'Frontend\eWalletController@checkcustomer_upline_tranfer_pv')->name('checkcustomer_upline_tranfer_pv');
Route::post('/check_customerbank', 'Frontend\eWalletController@check_customerbank')->name('check_customerbank')
  ->middleware('prevent-repeated-clicks');

// BEGIN eWallet transfer

// BEGIN eWallet withdraw
Route::post('home/withdraw/', 'Frontend\eWalletController@withdraw')->name('frontendwithdraw')
  ->middleware('prevent-repeated-clicks');

Route::get('fc_shipping_zip_code_js', 'Frontend\ShippingController@fc_shipping_zip_code_js')->name('fc_shipping_zip_code_js');

Route::get('expire_180', 'Frontend\FC\RunPerDayPerMonthController@expire_180')->name('expire_180');
Route::get('run_report_pv_ewallet', 'Frontend\FC\RunPerDayPerMonthController@run_report_pv_ewallet')->name('run_report_pv_ewallet');

// Route::get('RunbonusPerday', 'Frontend\FC\RunPerDayPerMonthController@RunbonusPerday')->name('RunbonusPerday');

Route::get('Runbonus_all_ewallet', 'Frontend\FC\RunPerDayPerMonthController@Runbonus_all_ewallet')->name('Runbonus_all_ewallet');

Route::get('bonus_allsale_permounth_check/{user_check}', 'Frontend\FC\RunPerDayPerMonth_allsale_checkController@bonus_allsale_permounth_check')->name('bonus_allsale_permounth_check');
Route::get('bonus_allsale_permounth_check2/{user_check}', 'Frontend\FC\RunPerDayPerMonth_allsale_checkController@bonus_allsale_permounth_check_2')->name('bonus_allsale_permounth_check2');

Route::get('bonus_allsale_permounth_01', 'Frontend\FC\RunPerDayPerMonth_orsale_01Controller@bonus_allsale_permounth_01')->name('bonus_allsale_permounth_01');
Route::get('bonus_allsale_permounth_02', 'Frontend\FC\RunPerDayPerMonth_orsale_01Controller@bonus_allsale_permounth_02')->name('bonus_allsale_permounth_02');
Route::get('bonus_allsale_permounth_03', 'Frontend\FC\RunPerDayPerMonth_orsale_03Controller@bonus_allsale_permounth_03')->name('bonus_allsale_permounth_03');
Route::get('bonus_allsale_permounth_04', 'Frontend\FC\RunPerDayPerMonth_orsale_03Controller@bonus_allsale_permounth_04')->name('bonus_allsale_permounth_04');
Route::get('bonus_allsale_permounth_05', 'Frontend\FC\RunPerDayPerMonth_orsale_03Controller@bonus_allsale_permounth_05')->name('bonus_allsale_permounth_05');
Route::get('bonus_allsale_permounth_06', 'Frontend\FC\RunPerDayPerMonth_orsale_03Controller@bonus_allsale_permounth_06')->name('bonus_allsale_permounth_06');


Route::get('Recashback_01', 'Frontend\FC\RunPerDayPerMonth_ReCashBackController@Recashback_01')->name('Recashback_01');
Route::get('Recashback_02', 'Frontend\FC\RunPerDayPerMonth_ReCashBackController@Recashback_02')->name('Recashback_02');
Route::get('Recashback_03', 'Frontend\FC\RunPerDayPerMonth_ReCashBackController@Recashback_03')->name('Recashback_03');

// ลด PV คงเหลือของลูกค้าแบบ manual + บันทึกยอดที่ตัดลงตาราง jang_pv
// Route::get('reduce_pv_preview', 'Frontend\FC\ReducePvManualController@reduce_pv_preview')->name('reduce_pv_preview');
// Route::get('reduce_pv_run', 'Frontend\FC\ReducePvManualController@reduce_pv_run')->name('reduce_pv_run')
//   ->middleware('prevent-repeated-clicks');

Route::get('update_intro', 'Frontend\FC2024\NewUplineFunctionController@update_intro')->name('update_intro');
Route::get('check_all_intro/{username_check}', 'Frontend\FC2024\NewUplineFunctionController@check_all_upline')->name('check_all_intro');
Route::get('check_all_upline/{username}', 'Frontend\FC2024\NewUpline3ABFunctionController@allupline')->name('check_all_upline');
Route::get('check_all_uni/{username}', 'Frontend\FC2024\NewUpline4ABFunctionController@alluni')->name('checkcheck_all_uni');

//Route::get('delete_empty_upline', 'Frontend\FC2024\NewUplineFunctionController@delete_empty_upline')->name('delete_empty_upline');
// Route::get('uplineAB', 'Frontend\FC2024\NewUpline2ABFunctionController@uplineAB')->name('uplineAB');


// Route::get('set_pv_upgrade', 'Frontend\FC2024\NewUplineFunctionController@set_pv_upgrade')->name('set_pv_upgrade');

// Route::get('RunbonusPerday2024', 'Frontend\FC2024\RunPerDay_pv_ab01Controller@RunbonusPerday')->name('RunbonusPerday2024')
//   ->middleware('prevent-repeated-clicks');
// Route::get('Runbonus8Perday', 'Frontend\FC2024\RunPerDay_pv_ab02Controller@Runbonus4Perday')->name('Runbonus8Perday')
//   ->middleware('prevent-repeated-clicks');

// Route::get('Runbonus8PerdayEwarlet', 'Frontend\FC2024\RunPerDay_pv_ab02Controller@bonus_4_03')
//   ->name('Runbonus8PerdayEwarlet')
//   ->middleware('prevent-repeated-clicks');

// Route::get('Runbonus9Perday', 'Frontend\FC2024\RunPerDay_pv_ab03Controller@Runbonus9Perday')->name('Runbonus9Perday')
//   ->middleware('prevent-repeated-clicks');
// Route::get('check_introduce_id/{username}', 'Frontend\FC2024\RunPerDay_pv_ab03Controller@check_introduce_id')->name('check_introduce_id')
//   ->middleware('prevent-repeated-clicks');
// Route::get('bonus_9_ewallet', 'Frontend\FC2024\RunPerDay_pv_ab03Controller@bonus_9_ewallet')->name('bonus_9_ewallet')
//   ->middleware('prevent-repeated-clicks');



// Route::get('bonus_7_all/{code}', 'Frontend\FC2024\RunPerDay_pv_ab04Controller@bonus_7_all')->name('bonus_7_all')
//   ->middleware('prevent-repeated-clicks');


// Route::get('bonus_7_ewallet', 'Frontend\FC2024\RunPerDay_pv_ab04Controller@bonus_7_ewallet')->name('bonus_7_ewallet')
//   ->middleware('prevent-repeated-clicks');


Route::get('RunbonusPerday2024/{date_run?}', 'Frontend\FC2024\RunPerDayController@RunbonusPerday')->name('RunbonusPerday2024')
  ->middleware('prevent-repeated-clicks');

Route::get('run_uplevel', 'Frontend\FC2024\CheckUplevelController@run_uplevel')->name('run_uplevel')
  ->middleware('prevent-repeated-clicks');

// Route::any('api_payment_test', 'Frontend\FC2024\ApiPAymentController@payment_complete_backend')->name('api_payment_test');


Route::post('api_payment_card', 'Frontend\FC2024\ApiPAymentController@api_payment_card')->name('api_payment_card');

// Route::get('RebuildNormalCustomerLine', 'Frontend\FC2024\DeleteCustomerCancelFunctionController@RebuildNormalCustomerLine')->name('RebuildNormalCustomerLine');


// BEGIN eWallet withdraw
Route::get('cron/bonus-all-sale-preview', 'Frontend\BonusAllSalePreviewCronController@run')->name('cron.bonus_all_sale_preview');


// กวาดลบบิลรอส่งเอกสารการชำระ (สถานะ 1) ที่ค้างเกิน 7 วัน — เรียกจาก cron ภายนอก
// GET /cron/purge-unpaid-orders[?days=7][&dry=1]
Route::get('cron/purge-unpaid-orders', function (\Illuminate\Http\Request $request) {
  $params = ['--days' => max(1, (int) $request->query('days', 7))];
  if ($request->query('dry')) {
    $params['--dry-run'] = true;
  }
  Artisan::call('orders:purge-unpaid', $params);

  return response()->json(['status' => 'success', 'output' => trim(Artisan::output())]);
})->name('cron.purge_unpaid_orders');
