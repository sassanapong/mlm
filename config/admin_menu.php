<?php

/**
 * แคตตาล็อกเมนูหลังบ้านที่กำหนดสิทธิ์ตามตำแหน่งได้ (หน้า /admin/position)
 * key = ชื่อ route หลักของเมนู (ใช้เป็นรหัสสิทธิ์ที่เก็บในตาราง admin_position_menus)
 * เมนูใหม่ที่เพิ่มในแถบเมนู: ใส่ที่นี่ด้วย แล้วไปติ๊กสิทธิ์ให้ตำแหน่งที่ต้องใช้ที่หน้า /admin/position
 * (เมนูที่ไม่อยู่ในรายการนี้ + หน้า Dashboard = ทุกคนเข้าได้)
 */
return [
    'groups' => [
        ['label' => 'Customer Service', 'items' => [
            ['key' => 'CustomerAll', 'label' => 'ระบบบริการสมาชิก'],
            ['key' => 'admin.register_applications', 'label' => 'ใบสมัครผ่านลิงก์'],
            ['key' => 'check_doc', 'label' => 'ตรวจเอกสาร'],
            ['key' => 'Issue', 'label' => 'แจ้งปัญหา'],
            ['key' => 'promotion_help', 'label' => 'โปรโมชั่นเพื่อนช่วยเพื่อน'],
        ]],
        ['label' => 'SalePage Setting', 'items' => [
            ['key' => 'salepage_setting', 'label' => 'รายการ SalePage'],
            ['key' => 'salepage_group', 'label' => 'กลุ่มย่อย (หมวด > กลุ่ม)'],
            ['key' => 'salepage_intro', 'label' => 'หน้า Affiliate (ส่วนแรก)'],
        ]],
        ['label' => 'จัดการสินค้า', 'items' => [
            ['key' => 'products', 'label' => 'จัดการสินค้า'],
            ['key' => 'product_category', 'label' => 'หมวดหมู่สินค้า'],
            ['key' => 'product_unit', 'label' => 'หน่วยสินค้า'],
            ['key' => 'product_size', 'label' => 'ขนาดสินค้า'],
            ['key' => 'materials', 'label' => 'วัตถุดิบ'],
        ]],
        ['label' => 'คลังสินค้า', 'items' => [
            ['key' => 'receive', 'label' => 'รับเข้าสินค้า'],
            ['key' => 'takeout', 'label' => 'ออกสินค้า'],
            ['key' => 'stock', 'label' => 'รายงานสต็อกสินค้า'],
            ['key' => 'branch', 'label' => 'สาขา'],
        ]],
        ['label' => 'จัดการขาย', 'items' => [
            ['key' => 'orders_list', 'label' => 'รายการสั่งซื้อ'],
            ['key' => 'orders_success', 'label' => 'รายการจัดส่ง'],
        ]],
        ['label' => 'กระเป๋าเงิน', 'items' => [
            ['key' => 'eWallet', 'label' => 'รายการ ฝากเงิน'],
            ['key' => 'withdraw', 'label' => 'รายการ ถอนเงิน'],
            ['key' => 'transfer', 'label' => 'รายการโอนเงิน'],
            ['key' => 'ewallet_import', 'label' => 'นำเข้า eWallet'],
        ]],
        ['label' => 'ระบบสมาชิก', 'items' => [
            ['key' => 'member', 'label' => 'สมาชิก (ผู้ดูแลระบบ)'],
            ['key' => 'admin_position', 'label' => 'ตำแหน่งและสิทธิ์เมนู'],
        ]],
        ['label' => 'ตั้งค่าระบบ', 'items' => [
            ['key' => 'shipping_location', 'label' => 'พื้นที่ห่างไกล'],
        ]],
        ['label' => 'รวมรายงาน', 'items' => [
            ['key' => 'ReportOrders', 'label' => 'รายงานยอดขาย'],
            ['key' => 'report_pv_balance_remain', 'label' => 'คะแนน Balance คงเหลือ'],
            ['key' => 'ReportWallet', 'label' => 'รายงานอนุมัติ E-Wallet'],
            ['key' => 'ReporJangPV', 'label' => 'รายงานการแจง PV'],
            ['key' => 'bonus_active_report', 'label' => 'โบนัสบริหาร team สายชั้น'],
            ['key' => 'log_uplavel', 'label' => 'รายงานการปรับตำแหน่ง'],
            ['key' => 'report_promo_rights', 'label' => 'รายงานสิทธิ์โปรอัพ STAR'],
            ['key' => 'report_register', 'label' => 'รายงานโบนัสสมัครสมาชิก'],
            ['key' => 'report_star_recash', 'label' => 'รายงานโบนัส STAR ReCash'],
        ]],
        ['label' => 'รายงานโบนัสตามรอบ', 'items' => [
            ['key' => 'report_bonus_es', 'label' => 'รายงาน Easy Cashback'],
            ['key' => 'log_pv_per_day', 'label' => 'รายงานเคลื่อนไหวคะแนนรายวัน'],
            ['key' => 'log_pv_per_day_ab_balance_all', 'label' => 'โบนัสบาลานซ์สายรายวัน'],
            ['key' => 'report_pv_per_day_ab_balance_bonus7', 'label' => 'โบนัสทีม Uni 24 ชั้น'],
            ['key' => 'report_pv_per_day_ab_balance', 'label' => 'โบนัสบาลานซ์ทีม W/S'],
            ['key' => 'report_pv_per_day_ab_balance_bonus9', 'label' => 'โบนัส Matching'],
            ['key' => 'cashback_report', 'label' => 'Re Cashback Report'],
        ]],
        ['label' => 'ประกาศและสรุป', 'items' => [
            ['key' => 'news_manage', 'label' => 'ประกาศข่าวสาร'],
            ['key' => 'bonus_summary', 'label' => 'สรุปโบนัสและเงื่อนไขการจ่าย'],
        ]],
        ['label' => 'การเรียนรู้', 'items' => [
            ['key' => 'mdk_learning', 'label' => 'Learning'],
            ['key' => 'mdk_ct', 'label' => 'Ct'],
        ]],
    ],
];
