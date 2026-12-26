<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientCaregiver extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'caregiver_id',
        'authorized_by',
        'relationship',
        'access_level',
        'valid_from',
        'valid_until',
        'is_active',
        'can_invite_members',
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'is_active' => 'boolean',
        'can_invite_members' => 'boolean',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function caregiver()
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    public function authorizedBy()
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function invitations()
    {
        return $this->hasMany(
            CaregiverInvitation::class,
            'patient_caregiver_id'
        );
    }

    public function isAuthorizationValid(): bool
    {
        return $this->is_active
            && (
                $this->valid_from === null
                || $this->valid_from->lte(now())
            )
            && (
                $this->valid_until === null
                || $this->valid_until->gte(now())
            );
    }
}
