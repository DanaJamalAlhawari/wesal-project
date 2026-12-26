<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Models\CareTask;
use App\Models\HomeCareTask;
use App\Models\Notification;
use App\Models\PatientCaregiver;
use App\Models\User;
use App\Models\ClinicalAlert;
use App\Models\DischargePlan;

class CareNotificationObserver
{
    // Generic messages keep clinical details inside the protected API.
    public function created($record): void
    {
        $this->notify($record);
    }

    public function updated($record): void
    {
        if ($record->wasChanged([
            'assigned_nurse_id', 'assigned_member_id', 'scheduled_at', 'status', 'doctor_id',
        ])) {
            $this->notify($record);
        }
    }

    private function notify($record): void
    {
        $recipients = [];
        if ($record instanceof CareTask) {
            $recipients[] = $record->assigned_nurse_id;
            $field = 'care_task_id';
            $type = 'task';
            $title = 'Nursing task updated';
        } elseif ($record instanceof HomeCareTask) {
            $member = $record->assignedMember()->first();
            $group = $record->careGroup()->first();
            if ($member && $member->is_active && $group && $group->is_active) {
                $link = PatientCaregiver::where('patient_id', $group->patient_id)
                    ->where('caregiver_id', $member->user_id)->first();
                if ($link && $link->isAuthorizationValid()) {
                    $recipients[] = $member->user_id;
                }
            }
            $field = 'home_care_task_id';
            $type = 'task';
            $title = 'Home care task updated';
        } elseif ($record instanceof Appointment) {
            $recipients[] = $record->doctor_id;
            $recipients[] = $record->patient?->user_id;
            $field = 'appointment_id';
            $type = 'appointment';
            $title = 'Appointment updated';
        } elseif ($record instanceof ClinicalAlert) {
            $admission = $record->admission;
            if ($admission) {
                $recipients = $admission->careTasks()->pluck('assigned_nurse_id')->all();
                $recipients[] = $admission->doctor_id;
            }
            $field = 'clinical_alert_id';
            $type = 'alert';
            $title = 'Clinical alert updated';
        } elseif ($record instanceof DischargePlan) {
            $recipients[] = $record->admission?->doctor_id;
            if ($record->status === 'approved') {
                $recipients[] = $record->admission?->patient?->user_id;
            }
            $field = 'discharge_plan_id';
            $type = 'general';
            $title = 'Discharge plan updated';
        } else {
            return;
        }

        foreach (array_unique(array_filter($recipients)) as $userId) {
            if (!User::whereKey($userId)->where('status', 'active')->exists()) {
                continue;
            }
            Notification::create([
                'user_id' => $userId,
                'title' => $title,
                'message' => 'Open your account to view the latest details.',
                'type' => $type,
                'priority' => 'medium',
                $field => $record->id,
            ]);
        }
    }
}
