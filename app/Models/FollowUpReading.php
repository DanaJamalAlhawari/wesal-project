<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpReading extends Model
{
    protected $fillable = ['follow_up_request_id', 'family_member_id', 'recorded_by', 'value',
        'secondary_value', 'unit', 'measured_at', 'notes'];
    protected $casts = ['value' => 'decimal:3', 'secondary_value' => 'decimal:3', 'measured_at' => 'datetime'];

    public function followUpRequest() { return $this->belongsTo(FollowUpRequest::class); }
    public function familyMember() { return $this->belongsTo(FamilyMember::class); }
    public function recordedBy() { return $this->belongsTo(User::class, 'recorded_by'); }
}
