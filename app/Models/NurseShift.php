<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NurseShift extends Model
{
    protected $fillable = ['nurse_id', 'department_id', 'starts_at', 'ends_at', 'is_active', 'created_by'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    public function nurse() { return $this->belongsTo(User::class, 'nurse_id'); }
    public function department() { return $this->belongsTo(Department::class); }
}
