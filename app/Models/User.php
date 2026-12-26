<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
   use HasApiTokens, HasFactory, Notifiable, SoftDeletes;
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
        'date_of_birth',
        'gender',
        'address',
        'profile_image',
        'preferred_language',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'date_of_birth' => 'date',
        'password' => 'hashed',
    ];

    // One-to-One
    public function patient()
    {
        return $this->hasOne(Patient::class);
    }

    // Doctor Admissions
    public function doctorAdmissions()
    {
        return $this->hasMany(Admission::class, 'doctor_id');
    }

    public function createdAdmissions()
    {
        return $this->hasMany(Admission::class, 'admitted_by');
    }

    // Doctor Instructions
    public function clinicalInstructions()
    {
        return $this->hasMany(
            ClinicalInstruction::class,
            'doctor_id'
        );
    }

    // Nursing Tasks
    public function assignedCareTasks()
    {
        return $this->hasMany(CareTask::class, 'assigned_nurse_id');
    }

    public function createdCareTasks()
    {
        return $this->hasMany(CareTask::class, 'created_by');
    }

    public function completedCareTasks()
    {
        return $this->hasMany(CareTask::class, 'completed_by');
    }

    // Medication Records
    public function medicationRecords()
    {
        return $this->hasMany(
            MedicationRecord::class,
            'administered_by'
        );
    }

    // Vital Signs
    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class, 'recorded_by');
    }

    // Appointments
    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    // Discharge Plans
    public function createdDischargePlans()
    {
        return $this->hasMany(DischargePlan::class, 'created_by');
    }

    public function approvedDischargePlans()
    {
        return $this->hasMany(DischargePlan::class, 'approved_by');
    }

    public function updatedDischargePlans()
    {
        return $this->hasMany(DischargePlan::class, 'updated_by');
    }

    // Patient Caregivers
    public function caregiverLinks()
    {
        return $this->hasMany(
            PatientCaregiver::class,
            'caregiver_id'
        );
    }

    public function sentCaregiverInvitations()
    {
        return $this->hasMany(CaregiverInvitation::class, 'invited_by');
    }

    public function authorizedCaregivers()
    {
        return $this->hasMany(
            PatientCaregiver::class,
            'authorized_by'
        );
    }

    // Many-to-Many
    public function caredPatients()
    {
        return $this->belongsToMany(
            Patient::class,
            'patient_caregivers',
            'caregiver_id',
            'patient_id'
        )->withPivot(
            'relationship',
            'access_level',
            'authorized_by',
            'valid_from',
            'valid_until',
            'is_active'
        )->withTimestamps();
    }

    // CareMate
    public function createdCareGroups()
    {
        return $this->hasMany(CareGroup::class, 'created_by');
    }

    public function careGroupMemberships()
    {
        return $this->hasMany(CareGroupMember::class);
    }

    public function careGroups()
    {
        return $this->belongsToMany(
            CareGroup::class,
            'care_group_members',
            'user_id',
            'care_group_id'
        )->withPivot(
            'id',
            'member_role',
            'joined_at',
            'is_active'
        )->withTimestamps();
    }

    public function createdHomeCareTasks()
    {
        return $this->hasMany(HomeCareTask::class, 'created_by');
    }

    public function completedHomeCareTasks()
    {
        return $this->hasMany(HomeCareTask::class, 'completed_by');
    }

    // AI Analyses
    public function reviewedAiAnalyses()
    {
        return $this->hasMany(AiAnalysis::class, 'reviewed_by');
    }

    // WISAL Notifications
    public function wisalNotifications()
    {
        return $this->hasMany(Notification::class);
    }

    // Role Helpers
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    public function isNurse(): bool
    {
        return $this->role === 'nurse';
    }

    public function isPatient(): bool
    {
        return $this->role === 'patient';
    }

    public function isFamily(): bool
    {
        return $this->role === 'caregiver';
    }

    public function isCaregiver(): bool
    {
        return $this->role === 'caregiver';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getFullNameAttribute(): string
    {
        return $this->first_name . ' ' . $this->last_name;
    }
}
