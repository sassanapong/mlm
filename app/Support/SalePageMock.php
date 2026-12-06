<?php

namespace App\Support;

/**
 * ข้อมูลตัวอย่างสำหรับ mockup SalePage (ยังไม่ต่อฐานข้อมูล)
 * ของจริงจะดึงจาก salepage / salepage_offers / products_cost
 */
class SalePageMock
{
    public static function page($slug = 'peem-coffee-plus')
    {
        return [
            'slug' => $slug,
            'name' => 'Peem Coffee Plus 39 in 1',
            'cta' => 'ดูโปรโมชัน',
            'video' => 'วิดีโอเปิดหน้า',
            'article_title' => 'มารู้จักโรคไม่ติดต่อเรื้อรัง (NCDs)',
            'article' => [
                'วันนี้คุณอาจรู้สึกสบายดี แต่จำได้ไหมว่าวัดความดันหรือตรวจน้ำตาลในเลือดครั้งล่าสุดเมื่อไหร่?',
                'เริ่มลดความเสี่ยงได้จากสิ่งที่ทำทุกวัน เช่น ลดหวาน ลดเค็ม ขยับร่างกายให้มากขึ้น และงดสูบบุหรี่',
            ],
            'slides' => ['ส่วนผสมพรีเมี่ยม สุดยอดราชาสมุนไพร 39 ชนิด', 'ไม่มีน้ำตาล ไม่มีไขมันทรานส์', 'ใช้สมุนไพรหญ้าหวานแทนน้ำตาล', 'ชงง่าย ดื่มได้ทุกวัน'],
            'guarantee_title' => 'ท้าให้ลอง เห็นผลเมื่อใช้อย่างต่อเนื่อง',
            'guarantee' => 'หากใช้สินค้าแล้วไม่พอใจ ยินดีคืนเงินเต็มจำนวน หากสินค้าเกิดปัญหาจากการขนส่ง แตกหัก หาย ไม่ตรงปก เปลี่ยนให้ใหม่ทันที',
            // ship: free = ส่งฟรี / flat = เก็บค่าส่งตามที่ตั้งในเซต
            'offers' => [
                ['id' => 1, 'name' => 'ชุด A', 'qty' => 1, 'price' => 350, 'retail' => 350, 'ship' => 'flat', 'ship_fee' => 50, 'badge' => ''],
                ['id' => 2, 'name' => 'ชุด B', 'qty' => 2, 'price' => 600, 'retail' => 700, 'ship' => 'flat', 'ship_fee' => 50, 'badge' => 'ขายดี'],
                ['id' => 3, 'name' => 'ชุดสุดคุ้ม', 'qty' => 4, 'price' => 950, 'retail' => 1400, 'ship' => 'free', 'ship_fee' => 0, 'badge' => 'สุดคุ้ม'],
            ],
        ];
    }

    public static function offer($id)
    {
        foreach (self::page()['offers'] as $o) {
            if ((int) $o['id'] === (int) $id) {
                return $o;
            }
        }
        return self::page()['offers'][0];
    }
}
