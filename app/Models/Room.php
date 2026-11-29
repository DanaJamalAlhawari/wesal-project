<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'room_number',
        'room_type',
        'floor',
        'capacity',
        'status',
    ];

    protected $casts = [
        'floor' => 'integer',
        'capacity' => 'integer',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function activeAdmissions()
    {
        return $this->hasMany(Admission::class)
            ->where('status', 'admitted');
    }
}