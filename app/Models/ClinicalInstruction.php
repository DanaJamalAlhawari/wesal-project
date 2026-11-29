<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicalInstruction extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'doctor_id',
        'title',
        'description',
        'priority',
        'status',
        'issued_at',
        'due_at',
        'visible_to_patient',
        'visible_to_family',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'visible_to_patient' => 'boolean',
        'visible_to_family' => 'boolean',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function careTasks()
    {
        return $this->hasMany(CareTask::class);
    }

    public function medicationRecords()
    {
        return $this->hasMany(MedicationRecord::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}