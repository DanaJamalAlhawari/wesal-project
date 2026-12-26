<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'room_id',
        'doctor_id',
        'admitted_by',
        'admission_date',
        'discharge_date',
        'admission_reason',
        'diagnosis',
        'status',
        'notes',
    ];

    protected $casts = [
        'admission_date' => 'datetime',
        'discharge_date' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function admittedBy()
    {
        return $this->belongsTo(User::class, 'admitted_by');
    }

    public function clinicalInstructions()
    {
        return $this->hasMany(ClinicalInstruction::class);
    }

    public function careTasks()
    {
        return $this->hasMany(CareTask::class);
    }

    public function medicationRecords()
    {
        return $this->hasMany(MedicationRecord::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class);
    }

    public function dischargePlan()
    {
        return $this->hasOne(DischargePlan::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function aiAnalyses()
    {
        return $this->hasMany(AiAnalysis::class);
    }

    public function clinicalAlerts()
    {
        return $this->hasMany(ClinicalAlert::class);
    }
}
