<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalMedicationDose extends Model
{
    protected $fillable = ['hospital_medication_order_id', 'admission_id', 'ordered_by', 'medication_name', 'dosage', 'instructions', 'scheduled_at', 'status', 'recorded_by', 'recorded_at', 'notes'];
    protected $casts = ['scheduled_at' => 'datetime', 'recorded_at' => 'datetime'];
    public function admission() { return $this->belongsTo(Admission::class); }
    public function recordedBy() { return $this->belongsTo(User::class, 'recorded_by'); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
