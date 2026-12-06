<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalePageOffer extends Model
{
    use SoftDeletes;

    protected $table = 'salepage_offers';

    protected $guarded = [];

    public const SHIP_MODES = ['flat', 'free'];

    public function items()
    {
        return $this->hasMany(SalePageOfferItem::class, 'offer_id');
    }

    public function page()
    {
        return $this->belongsTo(SalePage::class, 'salepage_id');
    }
}
