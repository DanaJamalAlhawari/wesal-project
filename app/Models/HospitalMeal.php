<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalMeal extends Model
{
    protected $fillable = ['admission_id', 'meal_date', 'meal', 'status', 'recorded_by', 'recorded_at', 'notes'];
    protected $casts = ['meal_date' => 'date', 'recorded_at' => 'datetime'];
    public function admission() { return $this->belongsTo(Admission::class); }
}
