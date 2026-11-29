<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CareGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'discharge_plan_id',
        'created_by',
        'name',
        'description',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function dischargePlan()
    {
        return $this->belongsTo(DischargePlan::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function memberships()
    {
        return $this->hasMany(CareGroupMember::class);
    }

    // Many-to-Many
    public function members()
    {
        return $this->belongsToMany(
            User::class,
            'care_group_members',
            'care_group_id',
            'user_id'
        )->withPivot(
            'id',
            'member_role',
            'joined_at',
            'is_active'
        )->withTimestamps();
    }

    public function homeCareTasks()
    {
        return $this->hasMany(HomeCareTask::class);
    }
}