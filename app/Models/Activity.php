<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $fillable = [
        'type', 'title', 'description',
        'deal_id', 'entity_id', 'person_id', 'owner_id',
        'due_at', 'completed_at', 'status', 'is_auto_generated',
        'tenant_id',
    ];

    protected $casts = [
        'due_at'           => 'datetime',
        'completed_at'     => 'datetime',
        'is_auto_generated' => 'boolean',
    ];

    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}