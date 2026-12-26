<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\NurseShift;
use App\Models\User;

class NursingAccess
{
    public static function departmentIds(User $nurse)
    {
        return NurseShift::where('nurse_id', $nurse->id)->where('is_active', true)
            ->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->whereHas('department', fn ($q) => $q->where('is_active', true))->pluck('department_id');
    }

    public static function scope($query, User $nurse): void
    {
        $departments = self::departmentIds($nurse);
        $query->where('status', 'admitted')->whereHas('patient')
            ->whereHas('room', fn ($q) => $q->whereIn('department_id', $departments));
    }

    public static function requireAccess(User $nurse, Admission $admission): void
    {
        $query = Admission::whereKey($admission->id);
        self::scope($query, $nurse);
        abort_unless($query->exists(), 403, 'This patient is not in your current department shift.');
    }
}
