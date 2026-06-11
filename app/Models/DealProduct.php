<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DealProduct extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'deal_id', 'name', 'reference',
        'quantity', 'unit_price', 'discount', 'total',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'discount'   => 'decimal:2',
        'total'      => 'decimal:2',
    ];

    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }
}