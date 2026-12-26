<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class FamilyMember extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = ['patient_id', 'name', 'normalized_name', 'relationship', 'relationship_other', 'code_version', 'is_active'];
    protected $hidden = ['normalized_name', 'code_version'];
    protected $casts = ['code_version' => 'integer', 'is_active' => 'boolean'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function hasValidAccess(): bool
    {
        return $this->is_active && $this->patient()->exists()
            && FamilyAccessCode::where('patient_id', $this->patient_id)
                ->where('is_active', true)->where('version', $this->code_version)->exists();
    }
}
