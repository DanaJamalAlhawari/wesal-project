<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VitalType extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'label_en',
        'label_ar',
        'default_unit',
        'supports_secondary_value',
        'is_primary',
        'is_active',
    ];

    protected $casts = [
        'supports_secondary_value' => 'boolean',
        'is_primary' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class);
    }
}
