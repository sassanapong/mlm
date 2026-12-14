<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

// กลุ่มย่อย (sub lv 2) ของ SalePage ภายใต้หมวดสินค้า (dataset_categories) เช่น หมวดสุขภาพ > กาแฟ 39
class SalePageGroup extends Model
{
    protected $table = 'salepage_groups';
    protected $guarded = ['id'];
}
