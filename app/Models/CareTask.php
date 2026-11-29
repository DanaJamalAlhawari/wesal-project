<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CareTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'clinical_instruction_id',
        'assigned_nurse_id',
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

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function clinicalInstruction()
    {
        return $this->belongsTo(ClinicalInstruction::class);
    }

    public function assignedNurse()
    {
        return $this->belongsTo(
            User::class,
            'assigned_nurse_id'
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

    public function medicationRecords()
    {
        return $this->hasMany(MedicationRecord::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class);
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