<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalActivity extends Model
{
    protected $fillable = ['admission_id', 'performed_by', 'type', 'message', 'occurred_at'];
    protected $casts = ['occurred_at' => 'datetime'];
    public function admission() { return $this->belongsTo(Admission::class); }
    public function performedBy() { return $this->belongsTo(User::class, 'performed_by'); }
}
