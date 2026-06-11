<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LeadFormSubmission extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'lead_form_id', 'deal_id', 'data', 'ip', 'source',
    ];

    protected $casts = ['data' => 'array'];

    public function form()
    {
        return $this->belongsTo(LeadForm::class, 'lead_form_id');
    }

    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }
}