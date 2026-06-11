<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AutomationRule extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name', 'trigger', 'trigger_days',
        'action', 'action_config', 'ativo',
    ];

    protected $casts = [
        'action_config' => 'array',
        'ativo'         => 'boolean',
    ];
}