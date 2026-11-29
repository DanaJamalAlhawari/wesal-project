<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Models\Department;
use App\Models\Admission;
use App\Models\DischargePlan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    private const ADMIN_FIELDS = [
        'id',
        'patient_id',
        'doctor_id',
        'department_id',
        'admission_id',
        'discharge_plan_id',
        'appointment_type',
        'title',
        'scheduled_at',
        'duration_minutes',
        'status',
        'created_at',
        'updated_at',
    ];

    // Display all appointments
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'patient_id' => 'nullable|integer|exists:patients,id',
            'doctor_id' => 'nullable|integer|exists:users,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'status' => 'nullable|in:scheduled,completed,cancelled,missed',
            'date' => 'nullable|date_format:Y-m-d',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Appointment::query()
            ->select(self::ADMIN_FIELDS)
            ->with($this->relationships());

        // Search
        if ($request->filled('search')) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->where('title', 'like', "%{$search}%")

                    ->orWhere(
                        'appointment_type',
                        'like',
                        "%{$search}%"
                    )

                    ->orWhereHas('patient', function ($p) use ($search) {
                        $p->where('first_name', 'like', "%{$search}%")
                          ->orWhere('last_name', 'like', "%{$search}%")
                          ->orWhere(
                              'medical_record_number',
                              'like',
                              "%{$search}%"
                          );
                    })

                    ->orWhereHas('doctor', function ($d) use ($search) {
                        $d->where('first_name', 'like', "%{$search}%")
                          ->orWhere('last_name', 'like', "%{$search}%");
                    });

            });
        }

        // Filters
        foreach ([
            'patient_id',
            'doctor_id',
            'department_id',
            'status'
        ] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $validated[$field]);
            }
        }

        // Filter by date
        if ($request->filled('date')) {
            $query->whereDate(
                'scheduled_at',
                $validated['date']
            );
        }

        $appointments = $query
            ->orderBy('scheduled_at', 'asc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Appointments retrieved successfully.',
            'appointments' => $appointments,
        ], 200);
    }

    // Create a new appointment
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => [
                'required',
                'integer',
                Rule::exists('patients', 'id')
                    ->whereNull('deleted_at'),
            ],

            'doctor_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'doctor')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],

            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id')
                    ->where('is_active', true),
            ],

            'admission_id' =>
                'nullable|integer|exists:admissions,id',

            'discharge_plan_id' =>
                'nullable|integer|exists:discharge_plans,id',

            'appointment_type' => 'required|string|max:100',
            'title' => 'required|string|max:200',

            'scheduled_at' => 'required|date|after:now',

            'duration_minutes' =>
                'nullable|integer|min:1|max:1440',
        ]);

        return DB::transaction(function () use ($validated) {

            $data = array_merge($validated, [
                'duration_minutes' =>
                    $validated['duration_minutes'] ?? 30,

                'status' => 'scheduled',
            ]);

            $this->lockParticipants(
                $data['patient_id'],
                [$data['doctor_id'] ?? null]
            );

            $this->validateRelationships($data);

            $this->checkConflict(
                $data['patient_id'],
                $data['doctor_id'] ?? null,
                $data['scheduled_at'],
                $data['duration_minutes']
            );

            $appointment = Appointment::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Appointment created successfully.',
                'appointment' =>
                    $this->appointmentDetails($appointment),
            ], 201);

        }, 3);
    }

    // Display a specific appointment
    public function show(Appointment $appointment)
    {
        return response()->json([
            'success' => true,
            'appointment' =>
                $this->appointmentDetails($appointment),
        ], 200);
    }

    // Update appointment
    public function update(
        Request $request,
        Appointment $appointment
    ) {
        $validated = $request->validate([

            'doctor_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'doctor')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],

            'department_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('departments', 'id')
                    ->where('is_active', true),
            ],

            'admission_id' =>
                'sometimes|nullable|integer|exists:admissions,id',

            'discharge_plan_id' =>
                'sometimes|nullable|integer|exists:discharge_plans,id',

            'appointment_type' =>
                'sometimes|required|string|max:100',

            'title' =>
                'sometimes|required|string|max:200',

            'scheduled_at' =>
                'sometimes|required|date|after:now',

            'duration_minutes' =>
                'sometimes|required|integer|min:1|max:1440',
        ]);

        return DB::transaction(function () use (
            $appointment,
            $validated
        ) {

            // Lock patient first
            Patient::query()
                ->lockForUpdate()
                ->findOrFail($appointment->patient_id);

            // Reload current appointment
            $appointment = Appointment::query()
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            // Only scheduled appointments can be updated
            if ($appointment->status !== 'scheduled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only scheduled appointments can be updated.',
                ], 409);
            }

            // Merge existing and updated values
            $data = array_replace(
                $appointment->getAttributes(),
                $validated
            );

            $this->lockParticipants(
                $appointment->patient_id,
                [
                    $appointment->doctor_id,
                    $data['doctor_id'] ?? null,
                ]
            );

            // Default duration
            $data['duration_minutes'] =
                $data['duration_minutes'] ?? 30;

            $this->validateRelationships($data);

            // Check for conflicts, excluding current appointment
            $this->checkConflict(
                $appointment->patient_id,
                $data['doctor_id'] ?? null,
                $data['scheduled_at'],
                $data['duration_minutes'],
                $appointment->id
            );

            $appointment->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Appointment updated successfully.',
                'appointment' =>
                    $this->appointmentDetails($appointment),
            ], 200);

        }, 3);
    }

    // Cancel appointment
    public function cancel(Appointment $appointment)
    {
        return DB::transaction(function () use ($appointment) {

            Patient::query()
                ->lockForUpdate()
                ->findOrFail($appointment->patient_id);

            $appointment = Appointment::query()
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            if ($appointment->status !== 'scheduled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only scheduled appointments can be cancelled.',
                ], 409);
            }

            $appointment->update([
                'status' => 'cancelled',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Appointment cancelled successfully.',
                'appointment' =>
                    $this->appointmentDetails($appointment),
            ], 200);

        }, 3);
    }

    // Delete cancelled appointment
    public function destroy(Appointment $appointment)
    {
        return DB::transaction(function () use ($appointment) {

            $appointment = Appointment::query()
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            if ($appointment->status !== 'cancelled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only cancelled appointments can be deleted.',
                ], 409);
            }

            if ($appointment->notifications()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete an appointment with related notifications.',
                ], 409);
            }

            $appointment->delete();

            return response()->json([
                'success' => true,
                'message' => 'Appointment deleted successfully.',
            ], 200);

        }, 3);
    }

    // Lock patient and doctor records
    private function lockParticipants(
        int $patientId,
        array $doctorIds
    ): void {
        Patient::query()
            ->lockForUpdate()
            ->findOrFail($patientId);

        $doctorIds = array_values(
            array_unique(
                array_filter($doctorIds)
            )
        );

        if (!empty($doctorIds)) {
            User::withTrashed()
                ->whereIn('id', $doctorIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
        }
    }

    // Validate related records
    private function validateRelationships(array $data): void
    {
        $patientId = (int) $data['patient_id'];

        // Validate doctor
        if (!empty($data['doctor_id'])) {

            $doctorExists = User::query()
                ->whereKey($data['doctor_id'])
                ->where('role', 'doctor')
                ->where('status', 'active')
                ->exists();

            if (!$doctorExists) {
                throw ValidationException::withMessages([
                    'doctor_id' => [
                        'The selected doctor is not active or valid.'
                    ],
                ]);
            }
        }

        // Validate department
        if (!empty($data['department_id'])) {

            $departmentExists = Department::query()
                ->whereKey($data['department_id'])
                ->where('is_active', true)
                ->exists();

            if (!$departmentExists) {
                throw ValidationException::withMessages([
                    'department_id' => [
                        'The selected department is not active.'
                    ],
                ]);
            }
        }

        // Validate admission
        if (!empty($data['admission_id'])) {

            $admissionExists = Admission::query()
                ->whereKey($data['admission_id'])
                ->where('patient_id', $patientId)
                ->whereIn('status', ['admitted', 'discharged'])
                ->exists();

            if (!$admissionExists) {
                throw ValidationException::withMessages([
                    'admission_id' => [
                        'The admission does not belong to this patient or is cancelled.'
                    ],
                ]);
            }
        }

        // Validate discharge plan
        if (!empty($data['discharge_plan_id'])) {

            $dischargePlan = DischargePlan::query()
                ->with('admission')
                ->findOrFail($data['discharge_plan_id']);

            if (
                !$dischargePlan->admission ||
                (int) $dischargePlan->admission->patient_id
                    !== $patientId
            ) {
                throw ValidationException::withMessages([
                    'discharge_plan_id' => [
                        'The discharge plan does not belong to this patient.'
                    ],
                ]);
            }

            if (
                $dischargePlan->status !== 'approved' ||
                !$dischargePlan->approved_by ||
                !$dischargePlan->approved_at
            ) {
                throw ValidationException::withMessages([
                    'discharge_plan_id' => [
                        'The discharge plan must be approved.'
                    ],
                ]);
            }

            if (
                !empty($data['admission_id']) &&
                (int) $dischargePlan->admission_id
                    !== (int) $data['admission_id']
            ) {
                throw ValidationException::withMessages([
                    'discharge_plan_id' => [
                        'The discharge plan does not match the selected admission.'
                    ],
                ]);
            }
        }
    }

    // Check appointment time conflicts
    private function checkConflict(
        int $patientId,
        ?int $doctorId,
        $scheduledAt,
        int $duration,
        ?int $ignoreId = null
    ): void {
        $start = Carbon::parse($scheduledAt);

        $end = $start->copy()->addMinutes($duration);

        $query = Appointment::query()
            ->where('status', 'scheduled')

            ->where('scheduled_at', '<', $end)

            ->whereRaw(
                'DATE_ADD(
                    scheduled_at,
                    INTERVAL COALESCE(duration_minutes, 30) MINUTE
                ) > ?',
                [$start->toDateTimeString()]
            )

            ->where(function ($q) use (
                $patientId,
                $doctorId
            ) {

                $q->where('patient_id', $patientId);

                if ($doctorId !== null) {
                    $q->orWhere('doctor_id', $doctorId);
                }

            });

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        $conflict = $query
            ->lockForUpdate()
            ->first(['id']);

        if ($conflict !== null) {
            throw ValidationException::withMessages([
                'scheduled_at' => [
                    'The patient or doctor already has an appointment during this time.'
                ],
            ]);
        }
    }

    // Administrative relationships
    private function relationships(): array
    {
        return [
            'patient' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'medical_record_number'
                ),

            'doctor' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),

            'department:id,name',

            'admission:id,patient_id,status,admission_date,discharge_date',

            'dischargePlan:id,admission_id,status',
        ];
    }

    // Return appointment details
    private function appointmentDetails(
        Appointment $appointment
    ) {
        return Appointment::query()
            ->select(self::ADMIN_FIELDS)
            ->with($this->relationships())
            ->findOrFail($appointment->id);
    }
}