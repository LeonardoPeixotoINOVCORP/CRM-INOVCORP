<?php


namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Deal extends Model
{
    use SoftDeletes, BelongsToTenant, LogsActivity;

    protected $fillable = [
        'title', 'entity_id', 'person_id', 'stage_id', 'owner_id',
        'value', 'probability', 'expected_close_date', 'notes',
        'proposal_file', 'proposal_sent_at',
        'follow_up_status', 'next_follow_up_at', 'follow_up_count',
    ];

    protected $casts = [
        'value'               => 'decimal:2',
        'expected_close_date' => 'date',
        'proposal_sent_at'    => 'datetime',
        'next_follow_up_at'   => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'title',
                'stage_id',
                'value',
                'follow_up_status',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    public function stage()
    {
        return $this->belongsTo(DealStage::class, 'stage_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function products()
    {
        return $this->hasMany(DealProduct::class);
    }

    public function files()
    {
        return $this->hasMany(DealFile::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function timeline()
    {
        return $this->hasMany(DealTimeline::class)->orderByDesc('created_at');
    }

    public function followUps()
    {
        return $this->hasMany(FollowUpSequence::class);
    }

    public function getTotalValueAttribute(): float
    {
        return $this->products->sum('total') ?: (float) $this->value;
    }
}