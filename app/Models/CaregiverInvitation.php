<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CaregiverInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'invited_by',
        'patient_caregiver_id',
        'invited_email',
        'relationship',
        'access_level',
        'token_hash',
        'status',
        'expires_at',
        'accepted_at',
        'accepted_by',
        'revoked_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function invitedBy()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function acceptedBy()
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function patientCaregiver()
    {
        return $this->belongsTo(PatientCaregiver::class);
    }
}
