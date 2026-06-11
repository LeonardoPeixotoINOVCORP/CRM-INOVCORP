<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEventAttendee extends Model
{
    protected $fillable = ['calendar_event_id', 'attendee_type', 'attendee_id'];

    public function attendee()
    {
        return $this->morphTo();
    }
}