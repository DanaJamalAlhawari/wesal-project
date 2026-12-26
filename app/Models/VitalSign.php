<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VitalSign extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'recorded_by',
        'care_task_id',
        'vital_type_id',
        'vital_type',
        'value',
        'secondary_value',
        'unit',
        'measured_at',
        'requires_review',
        'notes',
        'nursing_round', 'nursing_shift_code', 'nursing_shift_date',
    ];

    protected $casts = [
        'value' => 'decimal:3',
        'secondary_value' => 'decimal:3',
        'measured_at' => 'datetime',
        'requires_review' => 'boolean',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function careTask()
    {
        return $this->belongsTo(CareTask::class);
    }

    public function vitalType()
    {
        return $this->belongsTo(VitalType::class);
    }

    public function measurementType()
    {
        return $this->belongsTo(VitalType::class, 'vital_type_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function clinicalAlerts()
    {
        return $this->hasMany(ClinicalAlert::class);
    }
}
