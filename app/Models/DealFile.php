<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DealFile extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'deal_id', 'name', 'path', 'mime_type',
        'size', 'is_proposal', 'uploaded_by',
    ];

    protected $casts = [
        'is_proposal' => 'boolean',
    ];

    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}