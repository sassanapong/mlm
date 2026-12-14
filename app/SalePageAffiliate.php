<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SalePageAffiliate extends Model
{
    protected $table = 'salepage_affiliates';
    protected $guarded = ['id'];

    // ข้อมูลติดต่อที่แสดงในหน้าขาย: ถ้าสมาชิกบันทึกไว้ใช้ที่บันทึก (ปิดแสดง = ไม่แสดง)
    // ถ้ายังไม่เคยบันทึก ใช้ข้อมูลโปรไฟล์สมาชิก (ชื่อ เบอร์โทร LINE) เป็นค่าเริ่มต้น
    public static function contactFor($ref): ?self
    {
        if (!$ref) {
            return null;
        }
        $row = static::where('user_name', $ref)->first();
        if ($row) {
            return ($row->is_active && $row->hasContact()) ? $row : null;
        }
        $c = \DB::table('customers')->where('user_name', $ref)->first(['name', 'last_name', 'phone', 'line_id']);
        if (!$c) {
            return null;
        }
        $phone = preg_replace('/\D/', '', (string) $c->phone);
        $phone = preg_match('/^[0-9]{9,10}$/', $phone) ? $phone : null;
        $default = new static([
            'user_name' => $ref,
            'display_name' => trim(($c->name ?? '') . ' ' . ($c->last_name ?? '')) ?: null,
            'phone' => $phone,
            'line_id' => trim((string) $c->line_id) ?: null,
            'note' => 'ติดต่อสอบถาม / รับราคาพิเศษ',
            'is_active' => 1,
        ]);

        return $default->hasContact() ? $default : null;
    }

    // เบอร์โทรที่จะแสดง: ปิดแสดงเบอร์ (show_phone = 0) หรือไม่มีเบอร์ = ไม่แสดง (ยังไม่เคยตั้งค่า = แสดง)
    public function phoneShown(): ?string
    {
        $show = $this->show_phone === null ? true : (bool) $this->show_phone;

        return ($show && $this->phone) ? $this->phone : null;
    }

    public function hasContact(): bool
    {
        return (bool) ($this->phoneShown() || $this->lineUrl());
    }

    // ลิงก์ LINE: ใช้ line_url ที่สมาชิกใส่ (เฉพาะ https ของ line.me / lin.ee) ถ้าไม่มีใช้ line_id (@official หรือ id ส่วนตัว)
    public function lineUrl(): ?string
    {
        $url = trim((string) $this->line_url);
        if ($url !== '' && preg_match('~^https://(?:line\.me|lin\.ee|page\.line\.me|liff\.line\.me)/[^\s<>"\']*$~i', $url)) {
            return $url;
        }
        $id = (string) $this->line_id;
        if ($id === '' || !preg_match('/^@?[A-Za-z0-9._-]{1,59}$/', $id)) {
            return null;
        }
        return $id[0] === '@' ? 'https://line.me/R/ti/p/' . rawurlencode($id) : 'https://line.me/ti/p/~' . rawurlencode($id);
    }
}
