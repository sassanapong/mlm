<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

// ตำแหน่งผู้ดูแลหลังบ้าน (กำหนดสิทธิ์เมนูที่ /admin/position)
class AdminPosition extends Model
{
    protected $table = 'admin_positions';
    protected $guarded = ['id'];
}
