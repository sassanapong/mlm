<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;

/**
 * SalePage Setting — MOCKUP (ยังไม่ต่อฐานข้อมูล ใช้ข้อมูลตัวอย่างเท่านั้น)
 */
class SalePageSettingController extends Controller
{
    // สินค้าตัวอย่าง (ของจริงจะดึง selling_price จาก products_cost)
    private function mockProducts()
    {
        return [
            ['id' => 101, 'name' => 'Peem Coffee Plus 39 in 1', 'retail' => 350, 'pv' => 20],
            ['id' => 102, 'name' => 'ภีมโกโก้มอลล์', 'retail' => 320, 'pv' => 18],
            ['id' => 103, 'name' => 'แอปวี่ ดีท็อกซ์', 'retail' => 590, 'pv' => 30],
            ['id' => 104, 'name' => 'พราว คอลล่าพลัส', 'retail' => 690, 'pv' => 35],
            ['id' => 105, 'name' => 'ภีม เวคอัพ แบล็คคอฟฟี่', 'retail' => 330, 'pv' => 18],
            ['id' => 106, 'name' => 'ภีม พรนับพัน (ชามรกต)', 'retail' => 450, 'pv' => 25],
        ];
    }

    private function mockPages()
    {
        return [
            ['id' => 1, 'name' => 'Peem Coffee Plus 39 in 1', 'slug' => 'peem-coffee-plus', 'status' => 'active',
             'offers' => 3, 'start' => '01/12/2569', 'end' => '-', 'visits' => 1284, 'orders' => 96, 'updated' => '05/12/2569 14:20'],
            ['id' => 2, 'name' => 'ภีมโกโก้มอลล์ แคมเปญบูธ', 'slug' => 'peem-cocoa-booth', 'status' => 'draft',
             'offers' => 2, 'start' => '-', 'end' => '-', 'visits' => 0, 'orders' => 0, 'updated' => '04/12/2569 09:05'],
            ['id' => 3, 'name' => 'พราว คอลล่าพลัส ลดพิเศษปีใหม่', 'slug' => 'prao-newyear', 'status' => 'ended',
             'offers' => 2, 'start' => '15/11/2569', 'end' => '30/11/2569', 'visits' => 842, 'orders' => 51, 'updated' => '30/11/2569 23:59'],
        ];
    }

    public function index()
    {
        return view('backend/salepage_setting/index', ['pages' => $this->mockPages()]);
    }

    public function create()
    {
        return view('backend/salepage_setting/form', [
            'mode' => 'create', 'page' => null, 'products' => $this->mockProducts(),
        ]);
    }

    public function edit($id)
    {
        $page = collect($this->mockPages())->firstWhere('id', (int) $id) ?: $this->mockPages()[0];
        return view('backend/salepage_setting/form', [
            'mode' => 'edit', 'page' => $page, 'products' => $this->mockProducts(),
        ]);
    }

    // ตัวอย่างหน้ารายการคำสั่งซื้อหลังบ้านเมื่อมีออเดอร์ Type = SalePage ปนอยู่
    public function ordersMock()
    {
        $orders = [
            ['id' => 2051, 'code' => 'SP2612060003', 'user' => '-', 'name' => 'สมหญิง ใจงาม', 'pay' => 'transfer', 'total' => 650, 'date' => '06/12/2569 13:42', 'type' => 'salepage', 'system' => 'SalePage', 'status' => 'รอตรวจสอบสลิป', 'st' => 'wait', 'ref' => '0534768', 'offer' => 'ชุด B (2 ห่อ)'],
            ['id' => 2050, 'code' => 'SP2612060002', 'user' => '-', 'name' => 'วิชัย สุขสบาย', 'pay' => 'payso', 'total' => 950, 'date' => '06/12/2569 11:08', 'type' => 'salepage', 'system' => 'SalePage', 'status' => 'ชำระแล้ว · รอจัดส่ง', 'st' => 'paid', 'ref' => '0534768', 'offer' => 'ชุดสุดคุ้ม (4 ห่อ)'],
            ['id' => 2049, 'code' => '2612060007', 'user' => '6135984', 'name' => 'สมภพ หลวงวงศ์', 'pay' => 'e-wallet', 'total' => 4500, 'date' => '06/12/2569 10:15', 'type' => 'pv', 'system' => 'Web', 'status' => 'ชำระแล้ว · รอจัดส่ง', 'st' => 'paid', 'ref' => null, 'offer' => null],
            ['id' => 2048, 'code' => 'SP2612050001', 'user' => '-', 'name' => 'นภา พรหมมา', 'pay' => 'payso', 'total' => 400, 'date' => '05/12/2569 20:31', 'type' => 'salepage', 'system' => 'SalePage', 'status' => 'จัดส่งแล้ว', 'st' => 'sent', 'ref' => '0412233', 'offer' => 'ชุด A (1 ห่อ)'],
            ['id' => 2047, 'code' => '2612050012', 'user' => '0534768', 'name' => 'MDK Company', 'pay' => 'e-wallet', 'total' => 15000, 'date' => '05/12/2569 16:02', 'type' => 'hold', 'system' => 'Web', 'status' => 'จัดส่งแล้ว', 'st' => 'sent', 'ref' => null, 'offer' => null],
        ];
        return view('backend/salepage_setting/orders_mock', ['orders' => $orders]);
    }
}
