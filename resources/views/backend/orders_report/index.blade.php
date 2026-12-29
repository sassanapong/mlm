@extends('layouts.backend.app_new')



@section('head')
<meta charset="UTF-8">
@endsection

@section('css')
<style>
    .so-export { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
    .so-card { padding: 24px; }
    .so-filter { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; align-items: end; }
    .so-filter label { display: block; margin-bottom: 6px; }
    .so-filter .form-control { width: 100%; height: 40px; }
    .so-filter button { height: 40px; min-width: 110px; }
    .so-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin: 24px 0; }
    .so-stat { border: 1px solid #e2e8f0; border-left: 4px solid #064e3b; border-radius: 8px; padding: 16px 20px; background: #f8fafc; }
    .so-stat-label { color: #64748b; font-size: .875rem; }
    .so-stat-value { font-size: 1.35rem; font-weight: 600; white-space: nowrap; margin: 6px 0 2px; font-variant-numeric: tabular-nums; }
    .so-stat-count { color: #64748b; font-size: .75rem; }
    .so-table .dataTables_length { margin-bottom: 12px; }
    .so-table .dataTables_length select { min-width: 80px; margin: 0 6px; }
    .so-table .dataTables_info { margin-top: 12px; }
    .so-table .dataTables_paginate { margin-top: 12px; }
    .so-table table.dataTable thead th { background: #f1f5f9; padding: 12px 14px; border-bottom: 1px solid #cbd5e1; }
    .so-table table.dataTable tbody td { padding: 12px 14px; }
    .so-table table.dataTable tfoot td { padding: 12px 14px; font-weight: 600; }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">รายงาน</a></li>
        <li class="breadcrumb-item active" aria-current="page"> รายงานยอดขาย</li>
    </ol>
</nav>
@endsection
@section('content')


            <div class="intro-y flex items-center mt-8">
                <h2 class="text-lg font-medium mr-auto">
                    รายงานยอดขาย
                </h2>
                <div class="so-export">
                    <button id="export-excel" type="button" class="btn btn-outline-primary">Excel รายสินค้า</button>
                    <button id="export-orders" type="button" class="btn btn-primary">Excel รายออเดอร์ (ค่าส่ง)</button>
                </div>
            </div>


            <div class="intro-y box so-card mt-5">
                <form id="tabulator-html-filter-form" class="so-filter">
                        <div>
                            <label for="user_name" class="form-label">UserName</label>
                            <input type="text" id="user_name" class="form-control" placeholder="รหัสสมาชิก">
                        </div>
                        <div>
                            <label for="code_order" class="form-label">Code</label>
                            <input type="text" id="code_order" class="form-control" placeholder="เลขบิล">
                        </div>
                        <div>
                            <label for="s_date" class="form-label">From</label>
                            <input type="date" id="s_date" class="form-control" value="{{date('Y-m-d')}}">
                        </div>
                        <div>
                            <label for="e_date" class="form-label">To</label>
                            <input type="date" id="e_date" class="form-control" value="{{date('Y-m-d')}}">
                        </div>
                        <div>
                            <label for="payment_type" class="form-label">ประเภทชำระเงิน</label>
                            <select id="payment_type" class="form-control">
                                <option value="">ทั้งหมด</option>
                                <option value="ewallet">หักเงิน eWallet</option>
                                <option value="payso">ชำระผ่าน Payment</option>
                            </select>
                        </div>
                        <div>
                            <label for="has_shipping" class="form-label">ค่าขนส่ง</label>
                            <select id="has_shipping" class="form-control">
                                <option value="">ทั้งหมด</option>
                                <option value="1">เฉพาะบิลที่มีค่าส่ง</option>
                            </select>
                        </div>
                        <div><button id="search-form" type="button" class="btn btn-primary w-full">ค้นหา</button></div>
                </form>

                <div class="so-summary">
                    <div class="so-stat">
                        <div class="so-stat-label">หักเงิน eWallet (รวมค่าส่ง)</div>
                        <div class="so-stat-value"><span id="summary_ewallet_amount">0.00</span> บาท</div>
                        <div class="so-stat-count"><span id="summary_ewallet_count">0</span> ออเดอร์</div>
                    </div>
                    <div class="so-stat">
                        <div class="so-stat-label">ชำระผ่าน Payment (รวมค่าส่ง)</div>
                        <div class="so-stat-value"><span id="summary_payso_amount">0.00</span> บาท</div>
                        <div class="so-stat-count"><span id="summary_payso_count">0</span> ออเดอร์</div>
                    </div>
                    <div class="so-stat">
                        <div class="so-stat-label">โอนเงิน (รวมค่าส่ง)</div>
                        <div class="so-stat-value"><span id="summary_other_amount">0.00</span> บาท</div>
                        <div class="so-stat-count"><span id="summary_other_count">0</span> ออเดอร์</div>
                    </div>
                    <div class="so-stat">
                        <div class="so-stat-label">ค่าขนส่ง (รวมอยู่ในยอดข้างต้นแล้ว)</div>
                        <div class="so-stat-value"><span id="summary_shipping_amount">0.00</span> บาท</div>
                        <div class="so-stat-count"><span id="summary_shipping_count">0</span> ออเดอร์ที่มีค่าส่ง</div>
                    </div>
                </div>
                <div class="so-table overflow-x-auto">
                    <table id="workL" class="table table-striped table-hover dt-responsive display nowrap"
                        cellspacing="0">

                        <tfoot>
                            <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td style="text-align: end;"></td>
                                <td style="text-align: end;"></td>
                                <td style="text-align: end;"></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

    @endsection

    @section('script')


<script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.2/js/buttons.html5.min.js"></script>


        <script>
            $('#linkMenuTop .nav-item').eq(1).addClass('active');
        </script>
        <script>
            $('.page-content').css({
                'min-height': $(window).height() - $('.navbar').height()
            });
        </script>


        <script type="text/javascript">

        function numberWithCommas(x) {
        return parseFloat(x || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        }

        function updatePaymentSummary(summary) {
            var ewallet = summary.ewallet || {};
            var payso = summary.payso || {};
            var other = summary.other || {};

            $('#summary_ewallet_amount').text(numberWithCommas(ewallet.net_total || 0));
            $('#summary_ewallet_count').text(Number(ewallet.order_count || 0).toLocaleString('en-US'));
            $('#summary_payso_amount').text(numberWithCommas(payso.net_total || 0));
            $('#summary_payso_count').text(Number(payso.order_count || 0).toLocaleString('en-US'));
            $('#summary_other_amount').text(numberWithCommas(other.net_total || 0));
            $('#summary_other_count').text(Number(other.order_count || 0).toLocaleString('en-US'));
        }
        // ตารางมีแค่หน้าปัจจุบัน จึงดึงทุกรายการทีละชุดมาก่อนค่อยสร้างไฟล์ Excel
        async function exportAllToExcel() {
            var dt = table_order, button = $('#export-excel');
            var chunk = 1000, rows = [], json;
            button.prop('disabled', true).text('กำลังเตรียมไฟล์...');

            try {
                do {
                    var params = $.extend({}, dt.ajax.params(), { start: rows.length, length: chunk });
                    json = await $.ajax({ url: dt.ajax.url() || '{{ route('order_report_datable') }}', data: params });
                    rows = rows.concat(json.data);
                } while (json.data.length === chunk);

                var totals = json.footer_totals || {};
                var footer = ['', '', '', '', '', '', '', '', 'Total', numberWithCommas(totals.total_price),
                    numberWithCommas(totals.discount), numberWithCommas(totals.total), '', ''];
                downloadExcel(rows, dt.settings()[0].aoColumns.map(function(c) {
                    return { data: c.mData, title: c.sTitle };
                }), footer, document.title);
            } catch (error) {
                alert('สร้างไฟล์ Excel ไม่สำเร็จ กรุณาลองใหม่หรือเลือกช่วงวันที่ให้สั้นลง');
            } finally {
                button.prop('disabled', false).text('Excel รายสินค้า');
            }
        }

        function downloadExcel(rows, columns, footer, title) {
            var temp = $('<table><tfoot><tr>' + footer.map(function(v) { return '<td>' + v + '</td>'; }).join('') + '</tr></tfoot></table>')
                .hide().appendTo('body');
            var table = temp.DataTable({
                data: rows,
                columns: columns,
                dom: 'Bt',
                ordering: false,
                paging: false,
                deferRender: true,
                buttons: [{ extend: 'excelHtml5', title: title }]
            });
            table.button(0).trigger();
            setTimeout(function() { table.destroy(); temp.remove(); }, 2000);
        }

        // หนึ่งบิลหนึ่งแถว เน้นค่าขนส่ง ใช้ตัวกรองของการค้นหาครั้งล่าสุด
        async function exportOrdersToExcel() {
            var button = $('#export-orders');
            button.prop('disabled', true).text('กำลังเตรียมไฟล์...');

            try {
                var params = $.extend({}, table_order.ajax.params(), { export: 'orders' });
                var json = await $.ajax({ url: '{{ route('order_report_datable') }}', data: params });
                var sum = function(key) {
                    return json.data.reduce(function(total, row) { return total + row[key]; }, 0).toFixed(2);
                };
                var columns = [
                    { data: 'date', title: 'วันที่สั่งซื้อ' },
                    { data: 'code_order', title: 'รหัสการสั่งซื้อ' },
                    { data: 'user_name', title: 'รหัสสมาชิก' },
                    { data: 'name', title: 'ชื่อ-สกุล', render: $.fn.dataTable.render.text() },
                    { data: 'payment_type', title: 'ประเภทชำระเงิน' },
                    { data: 'sum_price', title: 'ยอดสินค้า' },
                    { data: 'discount', title: 'ส่วนลด' },
                    { data: 'shipping_price', title: 'ค่าขนส่ง' },
                    { data: 'total_price', title: 'ยอดชำระ (รวมค่าส่ง)' }
                ];
                var footer = ['', '', '', '', 'Total', sum('sum_price'), sum('discount'), sum('shipping_price'), sum('total_price')];

                downloadExcel(json.data, columns, footer, 'รายงานยอดขายรายออเดอร์');
            } catch (error) {
                alert('สร้างไฟล์ Excel ไม่สำเร็จ กรุณาลองใหม่หรือเลือกช่วงวันที่ให้สั้นลง');
            } finally {
                button.prop('disabled', false).text('Excel รายออเดอร์ (ค่าส่ง)');
            }
        }

            $(function() {
                table_order = $('#workL').DataTable({
                    dom: 'lrtip',
                    searching: false,
                    ordering: false,
                    lengthChange: true,
                    lengthMenu: [25, 50, 100, 500],
                    pageLength: 50,
                    responsive: true,
                    paging: true,
                    processing: true,
                    serverSide: true,
                    "language": {
                        "lengthMenu": "แสดง _MENU_ แถว",
                        "zeroRecords": "ไม่พบข้อมูล",
                        "info": "แสดงหน้า _PAGE_ จาก _PAGES_ หน้า",
                        "search": "ค้นหา",
                        "infoEmpty": "",
                        "infoFiltered": "",
                        "paginate": {
                            "first": "หน้าแรก",
                            "previous": "ย้อนกลับ",
                            "next": "ถัดไป",
                            "last": "หน้าสุดท้าย"
                        },
                        'processing': "กำลังโหลดข้อมูล",
                    },
                    ajax: {
                        url: '{{ route('order_report_datable') }}',
                        data: function(d) {
                            d.user_name = $('#user_name').val();
                        d.code_order = $('#code_order').val();
                        d.s_date = $('#s_date').val();
                        d.e_date = $('#e_date').val();
                        d.payment_type = $('#payment_type').val();
                        d.has_shipping = $('#has_shipping').val();


                        },
                        dataSrc: function(json) {
                            updatePaymentSummary(json.payment_summary || {});
                            var shipping = json.shipping_summary || {};
                            $('#summary_shipping_amount').text(numberWithCommas(shipping.total || 0));
                            $('#summary_shipping_count').text(Number(shipping.order_count || 0).toLocaleString('en-US'));
                            return json.data;
                        },
                    },


                    columns: [
                        // {
                        //     data: "id",
                        //     title: "ลำดับ",
                        //     className: "w-10 text-center",
                        // },
                        {
                            data: "date",
                            title: "วันที่สั่งซื้อ",
                            className: "w-10 text-center",
                        },
                        {
                            data: "code_order",
                            title: "รหัสการสั่งซื้อ",
                            className: "w-10 text-center",

                        },


                        {
                            data: "payment_type",
                            title: "ประเภทชำระเงิน",
                            className: "w-10 text-center",

                        },
                        {
                            data: "customers_user_name",
                            title: "รหัส",
                            className: "w-10 text-center",

                        },
                        {
                            data: "name",
                            title: "ชื่อ-สกุล",
                            className: "w-10 text-center",

                        },
                        {
                            data: "position",
                            title: "ตำแหน่ง",
                            className: "w-10 text-center",

                        },
                        {
                            data: "product_name",
                            title: "ชื่อสินค้า",
                            className: "w-10 text-center",

                        },
                        {
                            data: "amt",
                            title: "จำนวน",
                            className: "w-10 text-end",

                        },
                        {
                            data: "total_pv",
                            title: "PV",
                            className: "w-10 text-end",

                        },
                        {
                            data: "total_price",
                            title: "ราคาเต็ม",
                            className: "w-10 text-end",

                        },

                        {
                            data: "discount",
                            title: "ส่วนลดตามตำแหน่ง",
                            className: "w-10 text-end",

                        },
                        {
                            data: "total",
                            title: "สุทธิ",
                            className: "w-10 text-end",

                        },
                        {
                            data: "id_card",
                            title: "เลขบัตรประชาชน",
                            className: "w-10 text-center",

                            // className: "table-report__action w-10 text-center",
                        },
                        {
                            data: "address",
                            title: "ที่อยู่ตามบัตรประชาชน",
                            className: "w-10",

                            // className: "table-report__action w-10 text-center",
                        },


                    ], order: [[2, 'ASC']],

            "footerCallback": function() {
                var api = this.api();
                var totals = (api.ajax.json() || {}).footer_totals || {};

                $(api.column(8).footer()).html('Total');
                $(api.column(9).footer()).html(numberWithCommas(totals.total_price));
                $(api.column(10).footer()).html(numberWithCommas(totals.discount));
                $(api.column(11).footer()).html(numberWithCommas(totals.total));
            }

                });
                $('#export-excel').on('click', exportAllToExcel);
                $('#export-orders').on('click', exportOrdersToExcel);
                $('#search-form').on('click', function(e) {
                table_order.draw();
                e.preventDefault();
            });

            });
        </script>
    @endsection
