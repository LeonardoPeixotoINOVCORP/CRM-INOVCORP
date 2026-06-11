<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class FollowUpSequence extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id','deal_id', 'sequence_number', 'email_template_index',
        'sent_at', 'scheduled_at', 'status',
    ];

    protected $casts = [
        'sent_at'      => 'datetime',
        'scheduled_at' => 'datetime',
    ];

    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }
}