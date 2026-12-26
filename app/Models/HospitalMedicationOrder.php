<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalMedicationOrder extends Model
{
    protected $fillable = ['admission_id', 'doctor_id', 'medication_name', 'strength', 'strength_unit',
        'quantity_per_dose', 'dose_unit', 'administration_route', 'times_per_day', 'daily_times',
        'starts_on', 'ends_on', 'timezone', 'instructions', 'form_type', 'dose_description', 'application_site', 'infusion_volume_ml', 'infusion_duration_minutes'];
    protected $casts = ['daily_times' => 'array', 'quantity_per_dose' => 'decimal:3'];
    public function doses() { return $this->hasMany(HospitalMedicationDose::class); }
}
