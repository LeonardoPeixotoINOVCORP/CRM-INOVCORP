<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CalendarEvent extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $fillable = [
        'title', 'description', 'start_at', 'end_at',
        'location', 'color', 'eventable_type', 'eventable_id',
        'owner_id', 'all_day', 'tenant_id',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at'   => 'datetime',
        'all_day'  => 'boolean',
    ];

    public function eventable()
    {
        return $this->morphTo();
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function attendees()
    {
        return $this->hasMany(CalendarEventAttendee::class);
    }
}