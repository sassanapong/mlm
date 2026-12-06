<script>
    $(function() {
        table_orders = $('#table_orders').DataTable({
            searching: false,
            ordering: false,
            lengthChange: false,
            pageLength: 10,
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
                url: '{{ route('get_data_order_list_success') }}',
                data: function(d) {
                    d.Where = {};

                    $('.myWhere').each(function() {
                        if ($.trim($(this).val()) && $.trim($(this).val()) != '0') {
                            d.Where[$(this).attr('name')] = $.trim($(this).val());
                            if ($('#Search').val() == '') $('#btn-Excel').css("display",
                                "initial");
                        }
                    });
                    d.Like = {};
                    $('.myLike').each(function() {
                        if ($.trim($(this).val()) && $.trim($(this).val()) != '0') {
                            d.Like[$(this).attr('name')] = $.trim($(this).val());
                        }
                    });
                    d.Custom = {};
                    $('.myCustom').each(function() {
                        if ($.trim($(this).val()) && $.trim($(this).val()) != '0' && $(this)
                            .attr('type') != 'checkbox') {
                            d.Custom[$(this).attr('name')] = $.trim($(this).val());
                        }
                        if ($.trim($(this).val()) && $.trim($(this).val()) != '0' && $(this)
                            .is(':checked')) {
                            d.Custom[$(this).attr('name')] = $.trim($(this).val());
                        }
                    });
                },
            },
            columns: [{
                    data: "id",
                    title: "ลำดับ",
                    className: "table-report__action w-10 text-center",
                },
                {
                    data: "code_order",
                    title: "เลขออเดอร์",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                    render: function(d, t) { return t === 'display' ? '<b class="ol-code">' + d + '</b>' : d; },
                },
                {
                    data: "customers_user_name",
                    title: "รหัสผู้สั่งซื้อ",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                    render: function(d, t) { return t === 'display' && d === 'ผู้ซื้อทั่วไป' ? '<span class="ol-chip2 guest">ผู้ซื้อทั่วไป</span>' : d; },
                },
                {
                    data: "name",
                    title: "ผู้สั่งซื้อ",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                },
                {
                    data: "pay_type",
                    title: "ชำระโดย",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                    render: function(d, t) {
                        var m = { 'e-wallet': 'e-Wallet', 'payso': 'PaySo', 'transfer': 'โอน / สลิป' };
                        return t === 'display' ? (m[d] || d || '-') : d;
                    },
                },
                {
                    data: "total_price",
                    title: "จำนวนเงิน",
                    className: "table-report__action w-10 text-right whitespace-nowrap",
                    render: function(d, t) { return t === 'display' ? '<b class="ol-amt">' + String(d).replace(' บาท', '') + '</b> <small class="text-slate-400">บาท</small>' : d; },
                },

                {
                    data: "tracking_type",
                    title: "ขนส่ง",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                    render: function(d, t) { return t === 'display' ? (d ? '<span class="ol-chip2">' + d + '</span>' : '<span class="text-slate-300">-</span>') : d; },
                },

                {
                    data: "tracking_no",
                    title: "เลขพัสดุ",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                    render: function(d, t) { return t === 'display' ? (d ? '<span class="ol-code">' + d + '</span>' : '<span class="text-slate-300">-</span>') : d; },
                },
                {
                    data: "created_at",
                    title: "วันที่สั่งซื้อ",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                    render: function(d, t) { return d; },
                },
                {
                    data: "detail",
                    title: "สถานะ",
                    className: "table-report__action w-10 text-center whitespace-nowrap",
                },
                {
                    data: "id",
                    title: "",
                    className: "table-report__action text-center",
                },
                {
                    data: "id",
                    title: "",
                    className: "table-report__action w-10 text-center",
                },


            ],
            rowCallback: function(nRow, aData, dataIndex) {

                //คำนวนลำดับของ รายการที่แสดง
                var info = table_orders.page.info();
                var page = info.page;
                var length = info.length;
                var index = (page * length + (dataIndex + 1));

                var id = aData['id'];

                //แสดงเลขลำดับ
                $('td:nth-child(1)', nRow).html(`${index}`);


                //แสดงสถานะ
                var status = aData['detail'];
                var css_class = aData['css_class'];
                $('td:nth-last-child(3)', nRow).html(
                    `<span class="ol-pill ol-${css_class}">${status}</span>`);


                var code_order = aData['code_order'];
                var tracking_no = aData['tracking_no'];
                
                $('td:nth-last-child(2)', nRow).html(
                    `<a data-tw-toggle="modal" data-tw-target="#tracking" onclick="updatestatus('${code_order}','${tracking_no}')" class="btn text-white btn-sm btn-success mr-2 " title="อัปเดตเลขพัสดุ / ขนส่ง"> <i class="fa-solid fa-box"></i> </a>`
                );
                // Action

                var code_order = aData['code_order'];
                $('td:nth-last-child(1)', nRow).html(
                    `<a data-tw-toggle="modal" data-tw-target="#info_branch" onclick="view_detail_oeder('${code_order}')" class="btn btn-sm btn-warning mr-2 " title="ดูรายละเอียดออเดอร์"> <i class="fa-solid fa-magnifying-glass"></i> </a>`
                );


            },
        });
        $('.myWhere,.myLike,.datepicker,.iSort,.myCustom').on('change', function(e) {
            table_orders.draw();
        });
    });



    function view_detail_oeder(code_order) {
        window.location.href = `view_detail_oeder/${code_order}`;
    }

    function updatestatus(code_order,tracking_no) {
        $('#code_order').val(code_order)
        $('#tracking_no').val(tracking_no)
        
    }
</script>
