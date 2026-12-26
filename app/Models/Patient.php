<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'medical_record_number',
        'first_name',
        'last_name',
        'national_id',
        'date_of_birth',
        'gender',
        'blood_type',
        'phone',
        'address',
        'medical_history',
        'allergies',
        'emergency_contact_name',
        'emergency_contact_phone',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    // One-to-One inverse
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // One-to-Many
    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function caregiverLinks()
    {
        return $this->hasMany(PatientCaregiver::class);
    }

    // Many-to-Many
    public function caregivers()
    {
        return $this->belongsToMany(
            User::class,
            'patient_caregivers',
            'patient_id',
            'caregiver_id'
        )->withPivot(
            'relationship',
            'access_level',
            'authorized_by',
            'valid_from',
            'valid_until',
            'is_active'
        )->withTimestamps();
    }

    public function careGroups()
    {
        return $this->hasMany(CareGroup::class);
    }

    public function aiAnalyses()
    {
        return $this->hasMany(AiAnalysis::class);
    }

    public function clinicalAlerts()
    {
        return $this->hasMany(ClinicalAlert::class);
    }

    public function caregiverInvitations()
    {
        return $this->hasMany(CaregiverInvitation::class);
    }

    // Accessor
    public function getFullNameAttribute(): string
    {
        return $this->first_name . ' ' . $this->last_name;
    }
}
