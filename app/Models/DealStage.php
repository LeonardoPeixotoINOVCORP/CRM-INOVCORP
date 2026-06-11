<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DealStage extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name', 'color', 'order', 'is_won', 'is_lost', 'ativo',
    ];

    protected $casts = [
        'is_won'  => 'boolean',
        'is_lost' => 'boolean',
        'ativo'   => 'boolean',
    ];

    public function deals()
    {
        return $this->hasMany(Deal::class, 'stage_id');
    }
}