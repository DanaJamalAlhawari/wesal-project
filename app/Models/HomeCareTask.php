<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeCareTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'care_group_id',
        'assigned_member_id',
        'created_by',
        'completed_by',
        'title',
        'description',
        'priority',
        'status',
        'scheduled_at',
        'completed_at',
        'completion_notes',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function careGroup()
    {
        return $this->belongsTo(CareGroup::class);
    }

    public function assignedMember()
    {
        return $this->belongsTo(
            CareGroupMember::class,
            'assigned_member_id'
        );
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [
            'pending',
            'in_progress',
        ], true)
            && $this->scheduled_at !== null
            && $this->scheduled_at->isPast();
    }
}