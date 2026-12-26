<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'priority',
        'care_task_id',
        'appointment_id',
        'clinical_instruction_id',
        'home_care_task_id',
        'vital_sign_id',
        'ai_analysis_id',
        'discharge_plan_id',
        'clinical_alert_id',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function careTask()
    {
        return $this->belongsTo(CareTask::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function clinicalInstruction()
    {
        return $this->belongsTo(ClinicalInstruction::class);
    }

    public function homeCareTask()
    {
        return $this->belongsTo(HomeCareTask::class);
    }

    public function vitalSign()
    {
        return $this->belongsTo(VitalSign::class);
    }

    public function aiAnalysis()
    {
        return $this->belongsTo(AiAnalysis::class);
    }

    public function dischargePlan()
    {
        return $this->belongsTo(DischargePlan::class);
    }

    public function clinicalAlert()
    {
        return $this->belongsTo(ClinicalAlert::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): bool
    {
        if ($this->read_at !== null) {
            return true;
        }

        return $this->update([
            'read_at' => now(),
        ]);
    }
}
