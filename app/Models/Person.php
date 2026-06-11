<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Person extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $fillable = [
        'entity_id', 'name', 'email', 'phone',
        'mobile', 'position', 'notes', 'status', 'owner_id',
    ];

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function deals()
    {
        return $this->hasMany(Deal::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }
}