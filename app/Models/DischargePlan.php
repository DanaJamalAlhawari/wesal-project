<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DischargePlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'created_by',
        'updated_by',
        'approved_by',
        'discharge_instructions',
        'home_care_instructions',
        'follow_up_notes',
        'status',
        'approved_at',
        'planned_discharge_date',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'planned_discharge_date' => 'datetime',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function careGroups()
    {
        return $this->hasMany(CareGroup::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
