<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiAnalysis extends Model
{
    use HasFactory;

    protected $table = 'ai_analyses';

    protected $fillable = [
        'admission_id',
        'patient_id',
        'analysis_type',
        'model_name',
        'model_version',
        'input_summary',
        'analysis_result',
        'risk_level',
        'recommendations',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'analyzed_at',
    ];

    protected $casts = [
        'input_summary' => 'array',
        'analysis_result' => 'array',
        'reviewed_at' => 'datetime',
        'analyzed_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}