<nav class="side-nav">
    <a href="{{ route('admin.Dashboard') }}" class="intro-x flex items-center pl-5 pt-4 mt-3">
        <img alt="Midone - HTML Admin Template" class="w-24 mx-auto" src="{{ asset('frontend/images/logo_new.png') }}">

    </a>
    <div class="side-nav__devider my-6"></div>
    <ul>
        {{-- BEGIN ระบบสมาชิก --}}
        @adminCanRoute(['CustomerAll', 'admin.register_applications', 'check_doc', 'Issue', 'promotion_help'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="users" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    Customer Service
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>

            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['CustomerAll'])
                <li>
                    <a href="{{route('CustomerAll')}}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ระบบบริการสมาชิก </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['admin.register_applications'])
                <li>
                    <a href="{{ route('admin.register_applications') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="user-plus" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ใบสมัครผ่านลิงก์ </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['check_doc'])
                <li>
                    <a href="{{ route('check_doc') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="file-text" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ตรวจเอกสาร </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['Issue'])
                <li>
                    <a href="{{ route('Issue') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="mail" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> แจ้งปัญหา
                            {{-- <small class="text-xs px-1  rounded-full bg-danger text-white ml-1">{{ App\Reportissue::where('status', 1)->count() }}</small> --}}
                        </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['promotion_help'])
                <li>
                    <a href="{{ route('promotion_help') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="heart" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title">โปรโมชั่นเพื่อนช่วยเพื่อน <small
                                class="text-xs px-1  rounded-full bg-danger text-white ml-1"></small>
                        </div>
                    </a>
                </li>
                @endadminCanRoute
            </ul>
        </li>
        @endadminCanRoute
        {{-- END ระบบสมาชิก --}}
        <li class="side-nav__devider my-6"></li>
        {{-- BEGIN จัดการสินค้า --}}
        @adminCanRoute(['products', 'product_category', 'product_unit', 'product_size', 'materials'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="box" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    จัดการสินค้า
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                {{-- <li>
                    <a href="" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> กลุ่มสินค้า </div>
                    </a>
                </li> --}}
                @adminCanRoute(['products'])
                <li>
                    <a href="{{ route('products') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> จัดการสินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['product_category'])
                <li>
                    <a href="{{ route('product_category') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> หมวดหมู่สินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['product_unit'])
                <li>
                    <a href="{{ route('product_unit') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> หน่วยสินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['product_size'])
                <li>
                    <a href="{{ route('product_size') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ขนาดสินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['materials'])
                <li>
                    <a href="{{ route('materials') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> วัตถุดิบ </div>
                    </a>
                </li>
                @endadminCanRoute
                {{-- <li>
                    <a href="" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> สินค้าโปรโมชั่น </div>
                    </a>
                </li> --}}
            </ul>
        </li>
        @endadminCanRoute
        {{-- END จัดการสินค้า --}}

        {{-- BEGIN สต็อกสินค้า --}}
        @adminCanRoute(['receive', 'takeout', 'stock', 'stock_summary', 'branch'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="package" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    คลังสินค้า
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['receive'])
                <li>
                    <a href="{{ route('receive') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รับเข้าสินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['takeout'])
                <li>
                    <a href="{{ route('takeout') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ออกสินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['stock'])
                <li>
                    <a href="{{ route('stock') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายงานสต็อกสินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['stock_summary'])
                <li>
                    <a href="{{ route('stock_summary') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="layers" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> สรุปสต็อกสินค้า </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['branch'])
                <li>
                    <a href="{{ route('branch') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> สาขา </div>
                    </a>
                </li>
                @endadminCanRoute

            </ul>
        </li>
        @endadminCanRoute
        {{-- END สต็อกสินค้า --}}

        {{-- BEGIN จัดซื้อ (PO) --}}
        @adminCanRoute(['purchase_orders', 'purchase_orders_create', 'purchase_orders_report'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="clipboard-list" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    จัดซื้อ (PO)
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['purchase_orders'])
                <li>
                    <a href="{{ route('purchase_orders') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="file-text" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ใบสั่งซื้อ (PO) </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['purchase_orders_create'])
                <li>
                    <a href="{{ route('purchase_orders_create') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="file-plus" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> สร้างใบสั่งซื้อ </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['purchase_orders_report'])
                <li>
                    <a href="{{ route('purchase_orders_report') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="bar-chart-2" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายงานการสั่งซื้อ </div>
                    </a>
                </li>
                @endadminCanRoute
            </ul>
        </li>
        @endadminCanRoute
        {{-- END จัดซื้อ (PO) --}}

        @adminCanRoute(['sales_orders', 'sales_orders_create', 'sales_orders_report'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="clipboard-list" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    ใบสั่งขาย (SO)
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['sales_orders'])
                <li>
                    <a href="{{ route('sales_orders') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="file-text" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ใบสั่งขาย (SO) </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['sales_orders_create'])
                <li>
                    <a href="{{ route('sales_orders_create') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="file-plus" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> สร้างใบสั่งขาย </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['sales_orders_report'])
                <li>
                    <a href="{{ route('sales_orders_report') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="bar-chart-2" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายงานการขายส่ง </div>
                    </a>
                </li>
                @endadminCanRoute
            </ul>
        </li>
        @endadminCanRoute
        <li class="side-nav__devider my-6"></li>
        {{-- BEGIN ระบบการขาย --}}
        @adminCanRoute(['orders_list', 'orders_success'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="shopping-cart" class="menu__sub-icon "></i> </div>
                <div class="side-menu__title">
                    จัดการขาย
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['orders_list'])
                <li>
                    <a href="{{ route('orders_list') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายการสั่งซื้อ </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['orders_success'])
                <li>
                    <a href="{{ route('orders_success') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายการจัดส่ง </div>
                    </a>
                </li>
                @endadminCanRoute
                <li>
                    <a href="" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> สรุปยอดขาย </div>
                    </a>
                </li>


                <li>
                    <a href="" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ออกใบกำกับภาษี </div>
                    </a>
                </li>
                <li>
                    <a href="" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ระบบตัดรอบการจัดส่ง </div>
                    </a>
                </li>
                <li>
                    <a href="" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายการแจ้งโอนเงิน </div>
                    </a>
                </li>
                <li>
                    <a href="" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายงาน (แจงJP.) </div>
                    </a>
                </li>
            </ul>
        </li>
        @endadminCanRoute
        {{-- END ระบบการขาย --}}


        {{-- BEGIN กระเป๋าเงิน --}}
        @adminCanRoute(['eWallet', 'withdraw', 'transfer'])
        <li>
            <a href="javascript:;" class="side-menu  ">
                <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i> </div>
                <div class="side-menu__title">
                    กระเป๋าเงิน
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['eWallet'])
                <li>
                    <a href="{{ route('eWallet') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายการ ฝากเงิน </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['withdraw'])
                <li>
                    <a href="{{ route('withdraw') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายการ ถอนเงิน </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['transfer'])
                <li>

                    <a href="{{ route('transfer') }}" class="side-menu  ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> รายการโอนเงิน </div>
                    </a>
                </li>
                @endadminCanRoute

            </ul>
        </li>
        @endadminCanRoute

        {{-- END กระเป๋าเงิน --}}
        <li class="side-nav__devider my-6"></li>

        {{-- BEGIN ระบบสมาชิก --}}
        @adminCanRoute(['member', 'admin_roles', 'admin_login_logs'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="user" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    ระบบสมาชิก
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['member'])
                <li>
                    <a href="{{ route('member') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> สมาชิก </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['admin_roles'])
                <li>
                    <a href="{{ route('admin_roles') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="shield" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> กำหนดสิทธ์ (Role) </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['admin_login_logs'])
                <li>
                    <a href="{{ route('admin_login_logs') }}" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="history" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> ประวัติการเข้าใช้งาน </div>
                    </a>
                </li>
                @endadminCanRoute
                <li>
                    <a href="" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> เบิกแต้มสะสม </div>
                    </a>
                </li>
            </ul>
        </li>
        @endadminCanRoute
        @adminCanRoute(['shipping_location'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="sliders" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    ตั่งค่าระบบ
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['shipping_location'])
                <li>
                    <a href="{{ route('shipping_location') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> พื้นที่ห่างไกล </div>
                    </a>
                </li>
                @endadminCanRoute
                {{-- <li>
                    <a href="" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> กำหนดสิทธ์ (Role) </div>
                    </a>
                </li>
                <li>
                    <a href="" class="side-menu">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> เบิกแต้มสะสม </div>
                    </a>
                </li> --}}
            </ul>
        </li>
        @endadminCanRoute
        {{-- END ระบบสมาชิก --}}

        <li class="side-nav__devider my-6"></li>

        {{-- BEGIN ตั้งค่าเว็บไซต์ --}}
        @adminCanRoute(['ReportOrders', 'report_pv_balance_remain', 'ReportWallet', 'ReporJangPV', 'bonus_active_report', 'log_uplavel', 'report_register', 'report_star_recash'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="file-text" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    รวมรายงาน
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['ReportOrders'])
                <li>
                    <a href="{{ route('ReportOrders') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="shopping-cart" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานยอดขาย </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['report_pv_balance_remain'])
                <li>
                    <a href="{{ route('report_pv_balance_remain') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> คะแนน Balance คงเหลือ </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['ReportWallet'])
                <li>
                    <a href="{{ route('ReportWallet') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานอนุมัติ E-Wallet </div>
                    </a>
                </li>
                @endadminCanRoute

                @adminCanRoute(['ReporJangPV'])
                <li>
                    <a href="{{ route('ReporJangPV') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานการแจง PV </div>
                    </a>
                </li>
                @endadminCanRoute

                @adminCanRoute(['bonus_active_report'])
                <li>
                    <a href="{{ route('bonus_active_report') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> โบนัสบริหาร team สายชั้น </div>
                    </a>
                </li>
                @endadminCanRoute

                @adminCanRoute(['log_uplavel'])
                <li>
                    <a href="{{ route('log_uplavel') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานการปรับตำแหน่ง </div>
                    </a>
                </li>
                @endadminCanRoute

                     {{-- <li>
                    <a href="{{ route('report_xvvip') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานการสร้างทีม XVVIP </div>
                    </a>
                </li> --}}

                {{-- <li>
                    <a href="{{ route('report_copyright') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานโบนัสลิขสิทธิ์ </div>
                    </a>
                </li>

                <li>
                    <a href="{{ route('report_warning_copyright') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานโบนัสลิขสิทธิ์ 10 ชั้น </div>
                    </a>
                </li>

                <li>
                    <a href="{{ route('cashback_reportold') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานแจ้งลูกค้าประจำ 10 ชั้น </div>
                    </a>
                </li> --}}

                @adminCanRoute(['report_register'])
                <li>
                    <a href="{{ route('report_register') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานโบนัสสมัครสมาชิก </div>
                    </a>
                </li>
                @endadminCanRoute

                @adminCanRoute(['report_star_recash'])
                <li>
                    <a href="{{ route('report_star_recash') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รายงานโบนัส STAR ReCash </div>
                    </a>
                </li>
                @endadminCanRoute


            </ul>
        </li>
        @endadminCanRoute

        @adminCanRoute(['report_bonus_es', 'log_pv_per_day', 'log_pv_per_day_ab_balance_all', 'report_pv_per_day_ab_balance_bonus7', 'report_pv_per_day_ab_balance', 'report_pv_per_day_ab_balance_bonus9', 'cashback_report'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="file-text" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    รายงานโบนัสตามรอบ
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">

                @adminCanRoute(['report_bonus_es'])
                <li>
                    <a href="{{ route('report_bonus_es') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รานงาน Easy Cashback  </div>
                    </a>
                </li>  
                @endadminCanRoute


                @adminCanRoute(['log_pv_per_day'])
                <li>
                    <a href="{{ route('log_pv_per_day') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> รานงานเคลื่อนไหวคะแนนรายวัน  </div>
                    </a>
                </li>  
                @endadminCanRoute

                @adminCanRoute(['log_pv_per_day_ab_balance_all'])
                <li>
                    <a href="{{ route('log_pv_per_day_ab_balance_all') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> โบนัสบาลานซ์สายรายวัน  </div>
                    </a>
                </li>  
                @endadminCanRoute

                
                @adminCanRoute(['report_pv_per_day_ab_balance_bonus7'])
                <li>
                    <a href="{{ route('report_pv_per_day_ab_balance_bonus7') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title">  โบนัสทีมUni 24 ชั้น  </div>
                    </a>
                </li> 
                @endadminCanRoute


                
                @adminCanRoute(['report_pv_per_day_ab_balance'])
                <li>
                    <a href="{{ route('report_pv_per_day_ab_balance') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title">  โบนัสบาลานซ์ทีม W/S </div>
                    </a>
                </li> 
                @endadminCanRoute

                @adminCanRoute(['report_pv_per_day_ab_balance_bonus9'])
                <li>
                    <a href="{{ route('report_pv_per_day_ab_balance_bonus9') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title">    โบนัส Matching  </div>
                    </a>
                </li> 
                @endadminCanRoute
{{-- 
                 <li>
                    <a href="{{ route('log_pv_per_day_ab_balance_all') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> Easy Bonus Report </div>
                    </a>
                </li> --}}

               {{-- <li>
                    <a href="{{ route('easy_report_new') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> Easy Bonus Report (New) </div>
                    </a>
                </li>

                <li>
                    <a href="{{ route('allsale_report') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> All Sale Bonus Report </div>
                    </a>
                </li> --}}
{{-- 
                <li>
                    <a href="{{ route('allsale_report') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> All Sale Bonus Report </div>
                    </a>
                </li> --}}

                @adminCanRoute(['cashback_report'])
                <li>
                    <a href="{{ route('cashback_report') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="credit-card" class="menu__sub-icon "></i>
                        </div>
                        <div class="side-menu__title"> Re Cashback Report </div>
                    </a>
                </li>
                @endadminCanRoute

            </ul>
        </li>
        @endadminCanRoute
        {{-- END ตั้งค่าเว็บไซต์ --}}

        {{-- BEGIN ประกาศข่าวสาร --}}
        @adminCanRoute(['news_manage'])
        <li>
            <a href="{{ route('news_manage') }}" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="send" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    ประกาศข่าวสาร
                </div>
            </a>
        </li>
        @endadminCanRoute
        {{-- END ประกาศข่าวสาร --}}

        {{-- BEGIN ตั้งค่าเว็บไซต์ --}}
        @adminCanRoute(['mdk_learning', 'mdk_ct'])
        <li>
            <a href="javascript:;" class="side-menu ">
                <div class="side-menu__icon"> <i data-lucide="book-open" class="menu__sub-icon"></i> </div>
                <div class="side-menu__title">
                    การเรียนรู้
                    <div class="side-menu__sub-icon transform rotate-180"> <i data-lucide="chevron-down"></i> </div>
                </div>
            </a>
            <ul class="side-menu__sub-icon ml-4">
                @adminCanRoute(['mdk_learning'])
                <li>
                    <a href="{{ route('mdk_learning') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> Learning </div>
                    </a>
                </li>
                @endadminCanRoute
                @adminCanRoute(['mdk_ct'])
                <li>
                    <a href="{{ route('mdk_ct') }}" class="side-menu ">
                        <div class="side-menu__icon"> <i data-lucide="activity" class="menu__sub-icon "></i> </div>
                        <div class="side-menu__title"> Ct </div>
                    </a>
                </li>
                @endadminCanRoute
            </ul>
        </li>
        @endadminCanRoute
        {{-- END ตั้งค่าเว็บไซต์ --}}



        {{-- --}}



    </ul>
</nav>
