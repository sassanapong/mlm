<?php

/*
|--------------------------------------------------------------------------
| สิทธิ์การใช้งานหลังบ้าน (Admin Permissions)
|--------------------------------------------------------------------------
| แต่ละสิทธิ์ (key) ผูกกับรายการ route name ที่ต้องมีสิทธิ์นั้นถึงจะเข้าได้
| - route ที่อยู่ในหลายสิทธิ์: มีสิทธิ์ใดสิทธิ์หนึ่งก็เข้าได้
| - route ในกลุ่ม admin ที่ไม่อยู่ในรายการ และไม่อยู่ใน 'public_routes' จะถูกปฏิเสธ
|   (กันลืมผูกสิทธิ์เมื่อเพิ่ม route ใหม่ — ตรวจได้ด้วย php artisan admin:permission-check)
| - Role ที่เป็น is_super (ผู้บริหาร) ผ่านได้ทุกอย่าง
*/

return [

    // route ที่แอดมินทุกคนเข้าได้ (ไม่ต้องมีสิทธิ์)
    'public_routes' => [
        'admin.Dashboard',
        'admin_getProvince',
        'admin_getDistrict',
        'admin_getTambon',
        'admin_getZipcode',
    ],

    // route ที่เฉพาะผู้บริหาร (is_super) เท่านั้น
    'super_routes' => [
        'admin_roles',
        'admin_roles_create',
        'admin_roles_store',
        'admin_roles_edit',
        'admin_roles_update',
        'admin_roles_assign',
        'purchase_orders_company',
        'purchase_orders_company_save',
    ],

    'groups' => [

        'customer_service' => [
            'label' => 'Customer Service',
            'items' => [
                'cs.customers' => [
                    'label' => 'ระบบบริการสมาชิก (ดู/แก้ไขข้อมูลสมาชิก)',
                    'routes' => [
                        'CustomerAll', 'customer_all_datable', 'customer_all_export', 'update_position', 'cancel_user',
                        'info_customer', 'search_username', 'admin_login_user',
                        'admin_edit_form_info', 'admin_edit_form_info_card', 'admin_edit_form_address_delivery',
                        'admin_edit_form_info_bank', 'admin_edit_form_info_benefit',
                    ],
                ],
                'cs.edit_upline' => [
                    'label' => 'แก้ไขรหัสผู้แนะนำและอัพไลน์',
                    'routes' => ['admin_edit_upline'],
                ],
                'cs.register_applications' => [
                    'label' => 'ใบสมัครผ่านลิงก์',
                    'routes' => ['admin.register_applications', 'admin.register_applications.approve', 'admin.register_applications.reject'],
                ],
                'cs.check_doc' => [
                    'label' => 'ตรวจเอกสาร',
                    'routes' => ['check_doc', 'get_check_doc', 'admin_get_info_card', 'action_card_doc', 'admin_get_info_bank', 'action_bank_doc'],
                ],
                'cs.issue' => [
                    'label' => 'แจ้งปัญหา',
                    'routes' => ['Issue', 'get_repost_issue', 'get_data_info_issue', 'action_data_isseu'],
                ],
                'cs.promotion_help' => [
                    'label' => 'โปรโมชั่นเพื่อนช่วยเพื่อน',
                    'routes' => ['promotion_help', 'get_promotion_help', 'get_data_promotion_help', 'action_data_promo_help'],
                ],
            ],
        ],

        'product' => [
            'label' => 'จัดการสินค้า',
            'items' => [
                'product.products' => [
                    'label' => 'จัดการสินค้า',
                    'routes' => ['products', 'product/store', 'product/edit', 'product/edit_data', 'product/delete', 'product/get/slide', 'product/slide/update', 'product_stock_materials'],
                ],
                'product.category' => [
                    'label' => 'หมวดหมู่สินค้า',
                    'routes' => [
                        'product_category', 'product_category_store', 'product_category_edit', 'product_category_edit_data', 'product_category_delete',
                        'category_privileges_template', 'category_privileges', 'category_privileges_datable', 'category_privileges_import',
                        'category_privileges_store', 'category_privileges_export', 'category_privileges_clear',
                        'category_privileges_update', 'category_privileges_delete',
                    ],
                ],
                'product.unit' => [
                    'label' => 'หน่วยสินค้า',
                    'routes' => ['product_unit', 'product_unit_store', 'product_unit_edit', 'product_unit_edit_data', 'product_unit_delete'],
                ],
                'product.size' => [
                    'label' => 'ขนาดสินค้า',
                    'routes' => ['product_size', 'product_size_store', 'product_size_edit', 'product_size_edit_data', 'product_size_delete'],
                ],
                'product.materials' => [
                    'label' => 'วัตถุดิบ',
                    'routes' => ['materials', 'store_materials', 'get_materials', 'update_materials'],
                ],
            ],
        ],

        'stock' => [
            'label' => 'คลังสินค้า',
            'items' => [
                'stock.receive' => [
                    'label' => 'รับเข้าสินค้า',
                    'routes' => ['receive', 'get_data_warehouse_select', 'get_data_product_select', 'store_product', 'get_data_receive', 'get_data_product_unit'],
                ],
                'stock.takeout' => [
                    'label' => 'ออกสินค้า',
                    'routes' => [
                        'takeout', 'get_data_warehouse_select', 'get_data_product_select', 'takeout_product', 'get_data_takeout',
                        'get_data_matereials', 'get_max_input_atm_takeout', 'get_lot_number_takeout', 'get_lot_expired_date',
                    ],
                ],
                'stock.report' => [
                    'label' => 'รายงานสต็อกสินค้า / สรุปสต็อก',
                    'routes' => ['stock', 'get_data_stock_report', 'stockcard', 'get_stock_card', 'stock_summary'],
                ],
                'stock.branch' => [
                    'label' => 'สาขา / คลัง',
                    'routes' => [
                        'branch', 'store_branch', 'get_data_branch', 'get_data_info_branch', 'update_branch',
                        'warehouse', 'store_warehoues', 'get_data_warehouse', 'get_data_info_warehouse', 'update_warehouse',
                    ],
                ],
            ],
        ],

        'purchase' => [
            'label' => 'จัดซื้อ (PO)',
            'items' => [
                'po.view' => [
                    'label' => 'ดูใบสั่งซื้อ / พิมพ์ PDF',
                    'routes' => ['purchase_orders', 'purchase_orders_show', 'purchase_orders_pdf'],
                ],
                'po.create' => [
                    'label' => 'สร้าง / แก้ไขร่าง / ส่งอนุมัติ / ยกเลิก PO',
                    'routes' => [
                        'purchase_orders', 'purchase_orders_show', 'purchase_orders_create', 'purchase_orders_store',
                        'purchase_orders_edit', 'purchase_orders_update', 'purchase_orders_submit', 'purchase_orders_cancel', 'purchase_orders_sku',
                    ],
                ],
                'po.approve' => [
                    'label' => 'อนุมัติ / ตีกลับ / ยกเลิก PO',
                    'routes' => ['purchase_orders', 'purchase_orders_show', 'purchase_orders_approve', 'purchase_orders_reject', 'purchase_orders_cancel'],
                ],
                'po.receive' => [
                    'label' => 'รับของเข้าคลังจาก PO',
                    'routes' => ['purchase_orders', 'purchase_orders_show', 'purchase_orders_receive'],
                ],
                'po.report' => [
                    'label' => 'รายงานสรุปการสั่งซื้อ',
                    'routes' => ['purchase_orders_report'],
                ],
            ],
        ],

        'sales_order' => [
            'label' => 'ขายส่ง (SO)',
            'items' => [
                'so.view' => [
                    'label' => 'ดูใบสั่งขาย / พิมพ์ PDF',
                    'routes' => ['sales_orders', 'sales_orders_show', 'sales_orders_pdf', 'sales_orders_delivery_pdf'],
                ],
                'so.create' => [
                    'label' => 'สร้าง / แก้ไขร่าง / ส่งอนุมัติ / ยกเลิก SO',
                    'routes' => [
                        'sales_orders', 'sales_orders_show', 'sales_orders_create', 'sales_orders_store',
                        'sales_orders_edit', 'sales_orders_update', 'sales_orders_submit', 'sales_orders_cancel', 'sales_orders_sku', 'sales_orders_pdf',
                    ],
                ],
                'so.approve' => [
                    'label' => 'อนุมัติ / ตีกลับ / ยกเลิก / ปิดใบ SO',
                    'routes' => ['sales_orders', 'sales_orders_show', 'sales_orders_pdf', 'sales_orders_approve', 'sales_orders_reject', 'sales_orders_cancel', 'sales_orders_close'],
                ],
                'so.deliver' => [
                    'label' => 'ส่งของ (ตัดสต็อก) จาก SO',
                    'routes' => ['sales_orders', 'sales_orders_show', 'sales_orders_deliver', 'sales_orders_pdf', 'sales_orders_delivery_pdf', 'sales_orders_sku'],
                ],
                'so.void' => [
                    'label' => 'ยกเลิกใบส่งของ (คืนสต็อก)',
                    'routes' => ['sales_orders', 'sales_orders_show', 'sales_orders_void_delivery'],
                ],
                'so.report' => [
                    'label' => 'รายงานการขายส่ง',
                    'routes' => ['sales_orders_report', 'sales_orders_report_excel'],
                ],
            ],
        ],

        'sales' => [
            'label' => 'จัดการขาย',
            'items' => [
                'sales.orders' => [
                    'label' => 'รายการสั่งซื้อ',
                    'routes' => [
                        'orders_list', 'get_data_order_list', 'view_detail_oeder', 'view_detail_oeder_pdf', 'tracking_no', 'tracking_no_sort',
                        'orderexport', 'importorder', 'report_order_pdf',
                    ],
                ],
                'sales.shipping' => [
                    'label' => 'รายการจัดส่ง',
                    'routes' => ['orders_success', 'get_data_order_list_success', 'view_detail_oeder', 'view_detail_oeder_pdf', 'report_order_pdf'],
                ],
            ],
        ],

        'ewallet' => [
            'label' => 'กระเป๋าเงิน',
            'items' => [
                'ewallet.deposit' => [
                    'label' => 'รายการฝากเงิน (อนุมัติ/ไม่อนุมัติ)',
                    'routes' => ['eWallet', 'get_ewallet', 'get_info_ewallet', 'approve_update_ewallet', 'disapproved_update_ewallet'],
                ],
                'ewallet.withdraw' => [
                    'label' => 'รายการถอนเงิน (อนุมัติ/นำเข้า/ส่งออก)',
                    'routes' => ['withdraw', 'get_withdraw', 'get_info_ewallet', 'approve_update_ewallet', 'disapproved_update_ewallet', 'export', 'export2', 'import'],
                ],
                'ewallet.transfer' => [
                    'label' => 'รายการโอนเงิน',
                    'routes' => ['transfer', 'get_transfer', 'export_transfer', 'get_info_ewallet'],
                ],
            ],
        ],

        'report' => [
            'label' => 'รวมรายงาน',
            'items' => [
                'report.orders' => ['label' => 'รายงานยอดขาย', 'routes' => ['ReportOrders', 'order_report_datable']],
                'report.pv_balance' => [
                    'label' => 'คะแนน Balance คงเหลือ',
                    'routes' => [
                        'report_pv_balance_remain', 'report_pv_balance_remain_datable', 'report_pv_balance_remain_excel',
                        'report_pv_balance_remain_detail', 'report_pv_balance_remain_detail_datable',
                    ],
                ],
                'report.wallet' => ['label' => 'รายงานอนุมัติ E-Wallet', 'routes' => ['ReportWallet', 'wallet_report_datable', 'ReportAllEwallet']],
                'report.jangpv' => ['label' => 'รายงานการแจง PV', 'routes' => ['ReporJangPV', 'jangpv_report_datable']],
                'report.bonus_active' => [
                    'label' => 'โบนัสบริหาร team สายชั้น',
                    'routes' => ['bonus_active_report', 'bonus_active_report_datable', 'bonus_active_report_excel'],
                ],
                'report.log_uplavel' => ['label' => 'รายงานการปรับตำแหน่ง', 'routes' => ['log_uplavel', 'log_uplavel_report_datable']],
                'report.register' => ['label' => 'รายงานโบนัสสมัครสมาชิก', 'routes' => ['report_register', 'report_register_datable']],
                'report.star_recash' => ['label' => 'รายงานโบนัส STAR ReCash', 'routes' => ['report_star_recash', 'report_star_recash_datable']],
                'report.legacy' => [
                    'label' => 'รายงานเก่า (XVVIP / ลิขสิทธิ์ / Easy / All Sale)',
                    'routes' => [
                        'report_xvvip', 'report_xvvip_report_datable',
                        'report_warning_copyright', 'report_warning_copyright_datable',
                        'report_copyrightold', 'report_copyrightold_datable',
                        'report_copyright', 'report_copyright_datable',
                        'easy_report', 'easy_report_datable', 'easy_report_new', 'easy_report_datable_new',
                        'allsale_report', 'allsale_report_datable',
                        'cashback_reportold', 'cashback_report_datableold',
                    ],
                ],
            ],
        ],

        'bonus' => [
            'label' => 'รายงานโบนัสตามรอบ',
            'items' => [
                'bonus.easy_cashback' => ['label' => 'รายงาน Easy Cashback', 'routes' => ['report_bonus_es', 'bonus_es_datable', 'bonus_es_excel']],
                'bonus.pv_per_day' => [
                    'label' => 'รายงานเคลื่อนไหวคะแนนรายวัน',
                    'routes' => ['log_pv_per_day', 'log_pv_per_day_datable', 'log_pv_per_day_excel', 'log_pv_per_day_all_excel'],
                ],
                'bonus.balance_daily' => [
                    'label' => 'โบนัสบาลานซ์สายรายวัน',
                    'routes' => ['log_pv_per_day_ab_balance_all', 'log_pv_per_day_ab_balance_all_datable'],
                ],
                'bonus.uni24' => [
                    'label' => 'โบนัสทีม Uni 24 ชั้น',
                    'routes' => ['report_pv_per_day_ab_balance_bonus7', 'report_pv_per_day_ab_balance_bonus7_datable', 'report_pv_per_day_ab_balance_bonus7_excel'],
                ],
                'bonus.balance_ws' => [
                    'label' => 'โบนัสบาลานซ์ทีม W/S',
                    'routes' => ['report_pv_per_day_ab_balance', 'report_pv_per_day_ab_balance_datable', 'report_pv_per_day_ab_balance_excel'],
                ],
                'bonus.matching' => [
                    'label' => 'โบนัส Matching',
                    'routes' => ['report_pv_per_day_ab_balance_bonus9', 'report_pv_per_day_ab_balance_bonus9_datable', 'report_pv_per_day_ab_balance_bonus9_excel'],
                ],
                'bonus.recashback' => ['label' => 'Re Cashback Report', 'routes' => ['cashback_report', 'cashback_report_datable']],
            ],
        ],

        'admin' => [
            'label' => 'ระบบผู้ใช้หลังบ้าน',
            'items' => [
                'admin.members' => [
                    'label' => 'จัดการรหัสแอดมิน (สร้าง/เปลี่ยนรหัสผ่าน/ระงับ)',
                    'routes' => ['member', 'get_data_member', 'store_member', 'data_edit_password', 'change_password_member', 'delete_member'],
                ],
                'admin.login_logs' => [
                    'label' => 'ดูประวัติการเข้าใช้งาน',
                    'routes' => ['admin_login_logs'],
                ],
            ],
        ],

        'settings' => [
            'label' => 'ตั้งค่าระบบ',
            'items' => [
                'settings.shipping_location' => [
                    'label' => 'พื้นที่ห่างไกล',
                    'routes' => ['shipping_location', 'shipping_location_datable', 'add_shipping_location'],
                ],
            ],
        ],

        'content' => [
            'label' => 'ข่าวสาร / การเรียนรู้',
            'items' => [
                'content.news' => [
                    'label' => 'ประกาศข่าวสาร',
                    'routes' => ['news_manage', 'news_manage_store', 'news_manage_edit', 'news_manage_edit_data', 'news_manage_delete'],
                ],
                'content.learning' => [
                    'label' => 'การเรียนรู้ (Learning / Ct)',
                    'routes' => [
                        'mdk_learning', 'mdk_learning_store', 'mdk_learning_edit', 'mdk_learning_edit_data', 'mdk_learning_delete',
                        'mdk_ct', 'mdk_ct_store', 'mdk_ct_edit', 'mdk_ct_edit_data', 'mdk_ct_delete',
                    ],
                ],
            ],
        ],
    ],

    /*
    | Role เริ่มต้นตามเอกสารลูกค้า (seed ครั้งแรกเท่านั้น ไม่ทับของเดิม)
    | permissions: ใส่ key ของสิทธิ์ หรือ 'group:<ชื่อกลุ่ม>' เพื่อให้ทั้งกลุ่ม
    */
    'default_roles' => [
        'ผู้บริหาร' => [
            'is_super' => true,
            'description' => 'เข้าถึงได้ทุกเมนู แก้ไขรหัสผู้แนะนำ/อัพไลน์ ดูประวัติการเข้าใช้งาน และสร้างรหัสแอดมินย่อยได้',
            'permissions' => [],
        ],
        'การเงิน' => [
            'description' => 'Customer Service, คลังสินค้า, จัดการขาย, กระเป๋าเงิน, รวมรายงาน, รายงานโบนัสตามรอบ',
            'permissions' => [
                'cs.customers', 'cs.register_applications', 'cs.check_doc', 'cs.issue', 'cs.promotion_help',
                'group:stock', 'group:sales', 'group:ewallet', 'group:report', 'group:bonus',
                'po.view', 'po.approve', 'po.report',
            ],
        ],
        'คลังสินค้า' => [
            'description' => 'คลังสินค้า (รับเข้าสินค้า, รายงานสต็อก) และ จัดการขาย (รายการสั่งซื้อ)',
            'permissions' => ['stock.receive', 'stock.report', 'sales.orders', 'po.view', 'po.create', 'po.receive'],
        ],
        'แอดมิน' => [
            'description' => 'Customer Service, จัดการขาย (รายการสั่งซื้อ, รายการจัดส่ง), รวมรายงาน',
            'permissions' => [
                'cs.customers', 'cs.register_applications', 'cs.check_doc', 'cs.issue', 'cs.promotion_help',
                'sales.orders', 'sales.shipping', 'group:report',
            ],
        ],
    ],
];
