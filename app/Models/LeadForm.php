<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LeadForm extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name', 'slug', 'fields',
        'success_message', 'default_stage_id', 'ativo',
    ];

    protected $casts = [
        'fields' => 'array',
        'ativo'  => 'boolean',
    ];

    public function defaultStage()
    {
        return $this->belongsTo(DealStage::class, 'default_stage_id');
    }

    public function submissions()
    {
        return $this->hasMany(LeadFormSubmission::class);
    }
}