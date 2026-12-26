<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\FamilyMember;
use App\Models\FamilyNotification;
use App\Models\HospitalActivity;
use App\Models\Notification;

class HospitalActivityRecorder
{
    // Called inside the checklist transaction: the check, history and notifications commit together.
    public static function record(Admission $admission, int $nurseId, string $type, string $message): void
    {
        $activity = HospitalActivity::create([
            'admission_id' => $admission->id, 'performed_by' => $nurseId,
            'type' => $type, 'message' => $message, 'occurred_at' => now(),
        ]);
        foreach (FamilyMember::where('patient_id', $admission->patient_id)->where('is_active', true)->get() as $member) {
            if ($member->hasValidAccess()) {
                FamilyNotification::create(['family_member_id' => $member->id, 'hospital_activity_id' => $activity->id]);
            }
        }
        $patientUser = $admission->patient?->user;
        if ($patientUser && $patientUser->status === 'active') {
            Notification::create(['user_id' => $patientUser->id, 'title' => 'تحديث الرعاية داخل المستشفى',
                'message' => $message, 'type' => 'task', 'priority' => 'medium']);
        }
    }
}
