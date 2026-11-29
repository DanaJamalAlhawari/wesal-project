<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CareGroupMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'care_group_id',
        'user_id',
        'member_role',
        'joined_at',
        'is_active',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function careGroup()
    {
        return $this->belongsTo(CareGroup::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTasks()
    {
        return $this->hasMany(
            HomeCareTask::class,
            'assigned_member_id'
        );
    }
}