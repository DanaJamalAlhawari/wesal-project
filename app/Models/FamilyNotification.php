<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyNotification extends Model
{
    protected $fillable = ['family_member_id', 'hospital_activity_id', 'read_at'];
    protected $casts = ['read_at' => 'datetime'];
    public function activity() { return $this->belongsTo(HospitalActivity::class, 'hospital_activity_id'); }
}
