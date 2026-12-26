<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Patient;
use App\Models\Department;
use App\Models\Room;
use App\Models\Admission;
use App\Models\PatientCaregiver;
use App\Models\ClinicalInstruction;
use App\Models\CareTask;
use App\Models\MedicationRecord;
use App\Models\VitalSign;
use App\Models\DischargePlan;
use App\Models\Appointment;
use App\Models\CareGroup;
use App\Models\CareGroupMember;
use App\Models\HomeCareTask;
use App\Models\AiAnalysis;
use App\Models\Notification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Prevent execution in production
        if (!app()->environment(['local', 'testing'])) {
            throw new \RuntimeException(
                'Demo data is allowed only in local or testing environments.'
            );
        }

        // Prevent duplicate demo data
        if (
            Patient::withTrashed()
                ->where('medical_record_number', 'WISAL-DEMO-025')
                ->exists()
        ) {
            $this->command->warn(
                'Demo data already exists. Seeding skipped.'
            );

            return;
        }

        DB::transaction(function () {

            $now = now();

            // ==========================================
            // 01. EXISTING ADMIN
            // ==========================================

            $admin = User::where('email', 'admin@wisal.test')
                ->where('role', 'admin')
                ->where('status', 'active')
                ->firstOrFail();

            // Protect existing operational data

            $tables = [
                'admissions',
                'patient_caregivers',
                'clinical_instructions',
                'care_tasks',
                'medication_records',
                'vital_signs',
                'discharge_plans',
                'appointments',
                'care_groups',
                'care_group_members',
                'home_care_tasks',
                'ai_analyses',
                'notifications',
            ];

            foreach ($tables as $table) {
                if (DB::table($table)->exists()) {
                    throw new \RuntimeException(
                        "Table {$table} already contains data. "
                        . "Demo seeding stopped to protect existing records."
                    );
                }
            }

            // ==========================================
            // 02. CREATE DEMO USERS
            // ==========================================

            $doctor = User::where('email', 'doctor@wisal.test')
                ->where('role', 'doctor')
                ->where('status', 'active')
                ->firstOrFail();

            $nurse = User::where('email', 'nurse@wisal.test')
                ->where('role', 'nurse')
                ->where('status', 'active')
                ->firstOrFail();

            $family = User::where('email', 'family@wisal.test')
                ->where('role', 'caregiver')
                ->where('status', 'active')
                ->firstOrFail();

            $doctors = collect([$doctor]);

            $nurses = collect([$nurse]);

            $families = collect([$family]);

            for ($i = 2; $i <= 8; $i++) {
                $doctors->push(
                    $this->createUser('doctor', $i)
                );
            }

            for ($i = 2; $i <= 12; $i++) {
                $nurses->push(
                    $this->createUser('nurse', $i)
                );
            }

            for ($i = 2; $i <= 15; $i++) {
                $families->push(
                    $this->createUser('caregiver', $i)
                );
            }

            // ==========================================
            // 03. CREATE DEMO PATIENTS
            // ==========================================

            $existingPatient = Patient::where(
                'medical_record_number',
                'WISAL-0001'
            )->firstOrFail();

            $patients = collect([$existingPatient]);

            for ($i = 2; $i <= 25; $i++) {

                $user = $this->createUser(
                    'patient',
                    $i
                );

                $patient = Patient::create([
                    'user_id' => $user->id,

                    'medical_record_number' =>
                        'WISAL-DEMO-' . str_pad(
                            $i,
                            3,
                            '0',
                            STR_PAD_LEFT
                        ),

                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,

                    'date_of_birth' => $now->copy()
                        ->subYears(20 + $i)
                        ->toDateString(),

                    'gender' =>
                        $i % 2 === 0 ? 'female' : 'male',

                    'address' => 'Demo Address, Amman',

                    'emergency_contact_name' =>
                        'Demo Emergency Contact',

                    'emergency_contact_phone' =>
                        '0000000000',
                ]);

                $patients->push($patient);
            }

            // ==========================================
            // 04. GET HOSPITAL ROOMS
            // ==========================================

            $rooms = Room::query()
                ->where('status', 'available')
                ->where('capacity', '>=', 1)
                ->whereHas(
                    'department',
                    fn ($query) => $query
                        ->where('is_active', true)
                )
                ->orderBy('id')
                ->get();

            if ($rooms->count() < 10) {
                throw new \RuntimeException(
                    'At least 10 available rooms are required. '
                    . 'Run the basic RoomSeeder first.'
                );
            }

            // ==========================================
            // 05. CREATE ADMISSIONS
            // ==========================================

            $admissions = collect();

            for ($i = 0; $i < 25; $i++) {

                $patient = $patients[$i];

                $room = $rooms[$i % $rooms->count()];

                $doctor = $doctors[
                    $i % $doctors->count()
                ];

                $isActive = $i < 10;

                $admissionDate = $isActive
                    ? $now->copy()->subDays(($i % 6) + 1)
                    : $now->copy()->subDays(
                        (($i - 10) % 10) + 3
                    );

                $dischargeDate = $isActive
                    ? null
                    : $admissionDate->copy()->addDays(2);

                $admission = Admission::create([
                    'patient_id' => $patient->id,
                    'room_id' => $room->id,
                    'doctor_id' => $doctor->id,
                    'admitted_by' => $admin->id,

                    'admission_date' => $admissionDate,

                    'discharge_date' => $dischargeDate,

                    'admission_reason' =>
                        'Synthetic demo admission',

                    'status' => $isActive
                        ? 'admitted'
                        : 'discharged',
                ]);

                $admissions->push($admission);
            }

            // Add five historical admissions

            for ($i = 0; $i < 5; $i++) {

                $admissions->push(
                    Admission::create([
                        'patient_id' => $patients[$i]->id,
                        'room_id' => $rooms[$i]->id,
                        'doctor_id' => $doctors[$i]->id,
                        'admitted_by' => $admin->id,

                        'admission_date' =>
                            $now->copy()->subMonths(2),

                        'discharge_date' =>
                            $now->copy()->subMonths(2)
                                ->addDays(3),

                        'status' => 'discharged',

                        'admission_reason' =>
                            'Historical demo admission',
                    ])
                );
            }

            // Synchronize room occupancy

            foreach ($rooms as $room) {

                $occupied = $room->activeAdmissions()->count();

                $room->update([
                    'status' =>
                        $occupied >= $room->capacity
                            ? 'occupied'
                            : 'available',
                ]);
            }

            // ==========================================
            // 06. CLINICAL INSTRUCTIONS
            // ==========================================

            $instructions = collect();

            for ($i = 0; $i < 10; $i++) {

                $admission = $admissions[$i];

                $instruction = ClinicalInstruction::create([
                    'admission_id' => $admission->id,
                    'doctor_id' => $admission->doctor_id,

                    'title' =>
                        'Demo Care Instruction ' . ($i + 1),

                    'description' =>
                        'Synthetic record for software testing only.',

                    'priority' =>
                        $i % 3 === 0 ? 'high' : 'medium',

                    'status' => 'in_progress',

                    'issued_at' =>
                        $now->copy()->subHours(8),

                    'due_at' =>
                        $now->copy()->addHours(12),

                    'visible_to_patient' => false,
                    'visible_to_family' => false,
                ]);

                $instructions->push($instruction);
            }

            // ==========================================
            // 07. NURSING CARE TASKS
            // ==========================================

            $nursingTasks = collect();

            for ($i = 0; $i < 40; $i++) {

                $admissionIndex = $i % 10;

                $admission = $admissions[$admissionIndex];

                $nurse = $nurses[
                    $i % $nurses->count()
                ];

                $status = match ($i % 4) {
                    0 => 'completed',
                    1 => 'pending',
                    2 => 'in_progress',
                    default => 'pending',
                };

                $scheduledAt = $i % 4 === 3
                    ? $now->copy()->addHours($i + 1)
                    : $now->copy()->subHours(
                        ($i % 5) + 1
                    );

                $task = CareTask::create([
                    'admission_id' => $admission->id,

                    'clinical_instruction_id' =>
                        $instructions[$admissionIndex]->id,

                    'assigned_nurse_id' => $nurse->id,

                    'created_by' => $admission->doctor_id,

                    'title' =>
                        'Demo Nursing Task ' . ($i + 1),

                    'description' =>
                        'Synthetic nursing workflow task.',

                    'priority' =>
                        $i % 3 === 0 ? 'high' : 'medium',

                    'status' => $status,

                    'scheduled_at' => $scheduledAt,

                    'completed_at' =>
                        $status === 'completed'
                            ? $scheduledAt->copy()
                                ->addMinutes(10)
                            : null,

                    'completed_by' =>
                        $status === 'completed'
                            ? $nurse->id
                            : null,
                ]);

                $nursingTasks->push($task);
            }

            // ==========================================
            // 08. MEDICATION RECORDS
            // ==========================================

            foreach (
                $nursingTasks->where('status', 'completed')
                as $task
            ) {

                MedicationRecord::create([
                    'admission_id' => $task->admission_id,
                    'care_task_id' => $task->id,

                    'clinical_instruction_id' =>
                        $task->clinical_instruction_id,

                    'administered_by' =>
                        $task->completed_by,

                    'medication_name' =>
                        'DEMO TEST ITEM - NOT A MEDICATION',

                    'dosage' => 1,
                    'dosage_unit' => 'test_unit',

                    'administration_route' => null,

                    'scheduled_at' => $task->scheduled_at,

                    'administered_at' => $task->completed_at,

                    'notes' =>
                        'Synthetic test record. No medication was administered.',
                ]);
            }

            // ==========================================
            // 09. VITAL SIGNS
            // ==========================================

            $vitalTypes = [
                [
                    'type' => 'heart_rate',
                    'value' => 78,
                    'secondary' => null,
                    'unit' => 'bpm',
                ],
                [
                    'type' => 'temperature',
                    'value' => 36.8,
                    'secondary' => null,
                    'unit' => 'C',
                ],
                [
                    'type' => 'blood_pressure',
                    'value' => 120,
                    'secondary' => 80,
                    'unit' => 'mmHg',
                ],
                [
                    'type' => 'oxygen_saturation',
                    'value' => 98,
                    'secondary' => null,
                    'unit' => '%',
                ],
                [
                    'type' => 'respiratory_rate',
                    'value' => 16,
                    'secondary' => null,
                    'unit' => 'breaths/min',
                ],
                [
                    'type' => 'blood_glucose',
                    'value' => 95,
                    'secondary' => null,
                    'unit' => 'mg/dL',
                ],
            ];

            for ($i = 0; $i < 10; $i++) {

                foreach ($vitalTypes as $index => $vital) {

                    VitalSign::create([
                        'admission_id' => $admissions[$i]->id,

                        'recorded_by' =>
                            $nurses[
                                $i % $nurses->count()
                            ]->id,

                        'vital_type' => $vital['type'],

                        'value' => $vital['value'],

                        'secondary_value' =>
                            $vital['secondary'],

                        'unit' => $vital['unit'],

                        'measured_at' =>
                            $now->copy()
                                ->subHours($index + 1),

                        'requires_review' => false,

                        'notes' =>
                            'Synthetic demo measurement. Not real patient data.',
                    ]);
                }
            }

            // ==========================================
            // 10. DISCHARGE PLANS
            // ==========================================

            $plans = collect();

            for ($i = 0; $i < 25; $i++) {

                // Some active admissions have no plan
                if ($i >= 4 && $i < 10) {
                    continue;
                }

                $admission = $admissions[$i];

                $approved = $i < 2 || $i >= 10;

                $approvedAt = null;

                if ($approved) {

                    $approvedAt =
                        $admission->status === 'discharged'
                            ? $admission->discharge_date
                                ->copy()->subHour()
                            : $now->copy()->subHour();
                }

                $plan = DischargePlan::create([
                    'admission_id' => $admission->id,

                    'created_by' => $admission->doctor_id,

                    'approved_by' => $approved
                        ? $admission->doctor_id
                        : null,

                    'discharge_instructions' =>
                        'Synthetic demo discharge plan. Not a clinical instruction.',

                    'home_care_instructions' =>
                        'Demo home care coordination.',

                    'follow_up_notes' =>
                        'For software demonstration only.',

                    'status' => $approved
                        ? 'approved'
                        : 'pending_approval',

                    'approved_at' => $approvedAt,

                    'planned_discharge_date' =>
                        $admission->discharge_date
                        ?? $now->copy()->addDay(),
                ]);

                $plans->put($admission->id, $plan);
            }

            // ==========================================
            // 11. APPOINTMENTS
            // ==========================================

            for ($i = 0; $i < 25; $i++) {

                $admission = $admissions[$i];

                $plan = $plans->get($admission->id);

                $status = match ($i % 5) {
                    0 => 'completed',
                    1 => 'cancelled',
                    2 => 'missed',
                    default => 'scheduled',
                };

                $scheduledAt = $status === 'scheduled'
                    ? $now->copy()->addDays($i + 1)
                        ->setTime(10, 0)
                    : $now->copy()->subDays($i + 1)
                        ->setTime(10, 0);

                Appointment::create([
                    'patient_id' => $patients[$i]->id,

                    'doctor_id' => $admission->doctor_id,

                    'department_id' =>
                        $admission->room->department_id,

                    'admission_id' => $admission->id,

                    'discharge_plan_id' =>
                        $plan && $plan->status === 'approved'
                        && $status === 'scheduled'
                            ? $plan->id
                            : null,

                    'appointment_type' => 'follow_up',

                    'title' =>
                        'Demo Follow-up ' . ($i + 1),

                    'scheduled_at' => $scheduledAt,

                    'duration_minutes' => 30,

                    'status' => $status,
                ]);
            }

            // ==========================================
            // 12. FAMILY ACCESS & CARE GROUPS
            // ==========================================

            $groups = collect();

            for ($i = 0; $i < 5; $i++) {

                // Previously discharged patients
                $patient = $patients[$i + 10];

                $admission = $admissions[$i + 10];

                $plan = $plans->get($admission->id);

                $group = CareGroup::create([
                    'patient_id' => $patient->id,

                    'discharge_plan_id' => $plan?->id,

                    'created_by' => $admin->id,

                    'name' =>
                        'Demo Recovery Group ' . ($i + 1),

                    'description' =>
                        'Family care coordination demo.',

                    'start_date' =>
                        $now->copy()->subDays(2)
                            ->toDateString(),

                    'end_date' =>
                        $now->copy()->addMonths(2)
                            ->toDateString(),

                    'is_active' => true,
                ]);

                $groups->push($group);

                $members = collect();

                // Three family members in each group
                for ($j = 0; $j < 3; $j++) {

                    $family = $families[
                        ($i * 3) + $j
                    ];

                    PatientCaregiver::create([
                        'patient_id' => $patient->id,

                        'caregiver_id' => $family->id,

                        'authorized_by' => $admin->id,

                        'relationship' =>
                            ['sister', 'brother', 'relative'][$j],

                        'access_level' => 'limited',

                        'valid_from' =>
                            $now->copy()->subDays(2),

                        'valid_until' =>
                            $now->copy()->addMonths(3),

                        'is_active' => true,
                    ]);

                    $member = CareGroupMember::create([
                        'care_group_id' => $group->id,

                        'user_id' => $family->id,

                        'member_role' => $j === 0
                            ? 'coordinator'
                            : 'member',

                        'joined_at' =>
                            $now->copy()->subDays(2),

                        'is_active' => true,
                    ]);

                    $members->push($member);
                }

                // ======================================
                // 13. HOME CARE TASKS
                // ======================================

                $taskTitles = [
                    'Arrange transportation',
                    'Prepare daily necessities',
                    'Coordinate family visit',
                    'Follow-up appointment reminder',
                    'Organize home support schedule',
                ];

                for ($j = 0; $j < 5; $j++) {

                    $member = $members[$j % 3];

                    $status = match ($j) {
                        0 => 'completed',
                        1 => 'completed',
                        2 => 'pending',
                        3 => 'in_progress',
                        default => 'pending',
                    };

                    $scheduledAt = $j < 4
                        ? $now->copy()->subHours($j + 1)
                        : $now->copy()->addDay();

                    HomeCareTask::create([
                        'care_group_id' => $group->id,

                        'assigned_member_id' =>
                            $j === 4 ? null : $member->id,

                        'created_by' => $admin->id,

                        'completed_by' =>
                            $status === 'completed'
                                ? $member->user_id
                                : null,

                        'title' => $taskTitles[$j],

                        'description' =>
                            'Demo non-clinical coordination task.',

                        'priority' =>
                            $j === 2 ? 'high' : 'medium',

                        'status' => $status,

                        'scheduled_at' => $scheduledAt,

                        'completed_at' =>
                            $status === 'completed'
                                ? $scheduledAt->copy()
                                    ->addMinutes(15)
                                : null,
                    ]);
                }
            }

            // Expired caregiver authorization
            // Used to demonstrate operational alerts

            PatientCaregiver::create([
                'patient_id' => $patients[0]->id,

                'caregiver_id' => $families[0]->id,

                'authorized_by' => $admin->id,

                'relationship' => 'relative',

                'access_level' => 'basic',

                'valid_from' =>
                    $now->copy()->subMonths(2),

                'valid_until' =>
                    $now->copy()->subDays(2),

                'is_active' => true,
            ]);

            // ==========================================
            // 14. AI ANALYSES
            // ==========================================

            for ($i = 0; $i < 5; $i++) {

                AiAnalysis::create([
                    'patient_id' => $patients[$i]->id,

                    'admission_id' => $admissions[$i]->id,

                    'analysis_type' =>
                        'workflow_demo',

                    'model_name' => 'Demo Placeholder',

                    'model_version' => '0.0',

                    'input_summary' => [
                        'demo' => true,
                        'source' => 'synthetic_data',
                    ],

                    'analysis_result' => [
                        'demo' => true,
                        'generated_by_ai' => false,
                        'message' =>
                            'Placeholder for future AI integration.',
                    ],

                    'risk_level' => null,

                    'status' => 'completed',

                    'analyzed_at' =>
                        $now->copy()->subHours($i),
                ]);
            }

            // ==========================================
            // 15. NOTIFICATIONS
            // ==========================================

            $notifications = [
                [
                    'title' => 'Welcome to WISAL',
                    'message' =>
                        'Your administration dashboard is ready.',
                    'type' => 'general',
                    'priority' => 'low',
                ],
                [
                    'title' => 'Pending discharge plans',
                    'message' =>
                        'Review the discharge management board.',
                    'type' => 'reminder',
                    'priority' => 'medium',
                ],
                [
                    'title' => 'Home care tasks need assignment',
                    'message' =>
                        'Review unassigned CareMate tasks.',
                    'type' => 'reminder',
                    'priority' => 'high',
                ],
                [
                    'title' => 'Caregiver authorization review',
                    'message' =>
                        'An authorization has expired.',
                    'type' => 'reminder',
                    'priority' => 'high',
                ],
                [
                    'title' => 'Hospital operations summary',
                    'message' =>
                        'Review the current hospital statistics.',
                    'type' => 'general',
                    'priority' => 'medium',
                ],
            ];

            foreach ($notifications as $index => $notification) {

                Notification::create([
                    'user_id' => $admin->id,

                    'title' => $notification['title'],

                    'message' => $notification['message'],

                    'type' => $notification['type'],

                    'priority' => $notification['priority'],

                    'read_at' => $index === 0
                        ? $now->copy()->subMinute()
                        : null,
                ]);
            }

            foreach ($families as $family) {

                Notification::create([
                    'user_id' => $family->id,

                    'title' => 'Welcome to CareMate',

                    'message' =>
                        'Your demo care coordination account is ready.',

                    'type' => 'general',

                    'priority' => 'low',

                    'read_at' => null,
                ]);
            }

        });

        $this->command->info(
            'WISAL demo data seeded successfully!'
        );
    }

    // ==========================================
    // HELPER: CREATE DEMO USER
    // ==========================================

    private function createUser(
        string $role,
        int $number
    ): User {

        $email = $role
            . '.demo.'
            . $number
            . '@wisal.test';

        $user = new User();

        $user->first_name = ucfirst($role);

        $user->last_name = 'Demo ' . $number;

        $user->email = $email;

        $user->password = Hash::make('Wisal@123');

        $user->role = $role;

        $user->status = 'active';

        $user->preferred_language = 'en';

        $user->email_verified_at = now();

        $user->save();

        return $user;
    }
}
