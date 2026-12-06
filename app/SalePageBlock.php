<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SalePageBlock extends Model
{
    protected $table = 'salepage_blocks';

    protected $guarded = [];

    public const TYPES = ['video', 'text', 'carousel', 'guarantee'];

    public function getDataArrayAttribute(): array
    {
        $d = json_decode((string) $this->data, true);
        return is_array($d) ? $d : [];
    }
}
