<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalePage extends Model
{
    use SoftDeletes;

    protected $table = 'salepages';

    protected $guarded = [];

    protected $dates = ['start_at', 'end_at', 'published_at'];

    public const STATUSES = ['draft', 'active', 'inactive'];

    public function blocks()
    {
        return $this->hasMany(SalePageBlock::class, 'salepage_id')->orderBy('sort')->orderBy('id');
    }

    public function offers()
    {
        return $this->hasMany(SalePageOffer::class, 'salepage_id')->orderBy('sort')->orderBy('id');
    }

    // เปิดให้ผู้ซื้อเห็นได้ตอนนี้ไหม (เปิดใช้งาน + อยู่ในช่วงเวลา)
    public function isLive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $now = now();
        if ($this->start_at && $this->start_at->gt($now)) {
            return false;
        }
        if ($this->end_at && $this->end_at->lt($now)) {
            return false;
        }
        return true;
    }

    // สถานะที่แสดงในหน้ารายการ (active ที่หมดเวลาแล้ว = ended)
    public function displayStatus(): string
    {
        if ($this->status === 'active' && $this->end_at && $this->end_at->lt(now())) {
            return 'ended';
        }
        return $this->status;
    }
}
