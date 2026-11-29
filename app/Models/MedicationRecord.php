<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicationRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'care_task_id',
        'clinical_instruction_id',
        'administered_by',
        'medication_name',
        'dosage',
        'dosage_unit',
        'administration_route',
        'scheduled_at',
        'administered_at',
        'notes',
    ];

    protected $casts = [
        'dosage' => 'decimal:3',
        'scheduled_at' => 'datetime',
        'administered_at' => 'datetime',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function careTask()
    {
        return $this->belongsTo(CareTask::class);
    }

    public function clinicalInstruction()
    {
        return $this->belongsTo(ClinicalInstruction::class);
    }

    public function administeredBy()
    {
        return $this->belongsTo(User::class, 'administered_by');
    }
}