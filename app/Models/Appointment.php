<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'department_id',
        'admission_id',
        'discharge_plan_id',
        'appointment_type',
        'title',
        'description',
        'scheduled_at',
        'duration_minutes',
        'status',
        'notes',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function dischargePlan()
    {
        return $this->belongsTo(DischargePlan::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}