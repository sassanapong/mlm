<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SalePageAffiliate extends Model
{
    protected $table = 'salepage_affiliates';
    protected $guarded = ['id'];

    // ลิงก์ LINE จาก line_id ที่ผ่านการตรวจรูปแบบแล้ว (@official หรือ id ส่วนตัว)
    public function lineUrl(): ?string
    {
        $id = (string) $this->line_id;
        if ($id === '' || !preg_match('/^@?[A-Za-z0-9._-]{1,59}$/', $id)) {
            return null;
        }
        return $id[0] === '@' ? 'https://line.me/R/ti/p/' . rawurlencode($id) : 'https://line.me/ti/p/~' . rawurlencode($id);
    }
}
