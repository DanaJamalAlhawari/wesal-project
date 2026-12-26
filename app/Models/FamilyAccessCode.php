<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyAccessCode extends Model
{
    protected $fillable = ['patient_id', 'code_hash', 'version', 'is_active', 'created_by'];
    protected $hidden = ['code_hash'];
    protected $casts = ['version' => 'integer', 'is_active' => 'boolean'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
