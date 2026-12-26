<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpRequest extends Model
{
    protected $fillable = ['admission_id', 'doctor_id', 'type', 'title', 'instructions', 'dosage',
        'frequency', 'scheduled_at', 'location', 'vital_type_id', 'unit', 'starts_on', 'ends_on', 'status',
        'medication_duration', 'body_site', 'preparation'];
    protected $casts = ['scheduled_at' => 'datetime', 'starts_on' => 'date', 'ends_on' => 'date'];

    public function admission() { return $this->belongsTo(Admission::class); }
    public function vitalType() { return $this->belongsTo(VitalType::class); }
    public function readings() { return $this->hasMany(FollowUpReading::class); }
}
