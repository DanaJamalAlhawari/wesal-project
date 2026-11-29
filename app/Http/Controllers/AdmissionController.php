<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Patient;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdmissionController extends Controller
{
    // Administrative information only
    private const ADMIN_FIELDS = [
        'id',
        'patient_id',
        'room_id',
        'doctor_id',
        'admitted_by',
        'admission_date',
        'discharge_date',
        'status',
        'created_at',
        'updated_at',
    ];

    // Display all admissions
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'patient_id' => 'nullable|integer|exists:patients,id',
            'doctor_id' => 'nullable|integer|exists:users,id',
            'room_id' => 'nullable|integer|exists:rooms,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'status' => 'nullable|in:admitted,discharged,cancelled',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Admission::query()
            ->select(self::ADMIN_FIELDS)
            ->with([
                'patient:id,first_name,last_name,medical_record_number',
                'room:id,department_id,room_number,capacity,status',
                'room.department:id,name',
                'doctor' => fn ($q) => $q->withTrashed()
                    ->select('id', 'first_name', 'last_name'),
                'admittedBy' => fn ($q) => $q->withTrashed()
                    ->select('id', 'first_name', 'last_name'),
            ]);

        // Search by patient name or medical record number
        if ($request->filled('search')) {
            $search = $validated['search'];

            $query->whereHas('patient', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere(
                          'medical_record_number',
                          'like',
                          "%{$search}%"
                      )
                      ->orWhereRaw(
                          "CONCAT(first_name, ' ', last_name) LIKE ?",
                          ["%{$search}%"]
                      );
                });
            });
        }

        // Filters
        foreach ([
            'patient_id',
            'doctor_id',
            'room_id',
            'status'
        ] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $validated[$field]);
            }
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->whereHas('room', function ($q) use ($validated) {
                $q->where(
                    'department_id',
                    $validated['department_id']
                );
            });
        }

        $admissions = $query
            ->latest('admission_date')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Admissions retrieved successfully.',
            'admissions' => $admissions,
        ], 200);
    }

    // Register a new admission
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => [
                'required',
                'integer',
                Rule::exists('patients', 'id')
                    ->whereNull('deleted_at'),
            ],

            'room_id' => 'required|integer|exists:rooms,id',

            'doctor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'doctor')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],

            'admission_date' => 'nullable|date|before_or_equal:now',
        ]);

        return DB::transaction(function () use ($request, $validated) {

            // Lock patient record
            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($validated['patient_id']);

            // Lock room to prevent overbooking
            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($validated['room_id']);

            // Verify doctor account
            User::query()
                ->where('role', 'doctor')
                ->where('status', 'active')
                ->findOrFail($validated['doctor_id']);

            // Prevent multiple active admissions
            if (
                $patient->admissions()
                    ->where('status', 'admitted')
                    ->exists()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Patient already has an active admission.',
                ], 409);
            }

            // Validate room availability
            $this->validateRoomAvailability($room);

            // Create admission
            $admission = Admission::create([
                'patient_id' => $patient->id,
                'room_id' => $room->id,
                'doctor_id' => $validated['doctor_id'],
                'admitted_by' => $request->user()->id,
                'admission_date' => $validated['admission_date']
                    ?? now(),
                'status' => 'admitted',
            ]);

            // Update room occupancy
            $this->syncRoomStatus($room);

            return response()->json([
                'success' => true,
                'message' => 'Patient admitted successfully.',
                'admission' => $this->admissionDetails($admission),
            ], 201);
        });
    }

    // Display a specific admission
    public function show(Admission $admission)
    {
        return response()->json([
            'success' => true,
            'admission' => $this->admissionDetails($admission),
        ], 200);
    }

    // Update admission administrative information
    public function update(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'doctor_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'doctor')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
        ]);

        return DB::transaction(function () use ($admission, $validated) {

            $admission = Admission::query()
                ->lockForUpdate()
                ->findOrFail($admission->id);

            // Only active admissions can be updated
            if ($admission->status !== 'admitted') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only active admissions can be updated.',
                ], 409);
            }

            if (isset($validated['doctor_id'])) {
                User::query()
                    ->where('role', 'doctor')
                    ->where('status', 'active')
                    ->findOrFail($validated['doctor_id']);
            }

            $admission->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Admission updated successfully.',
                'admission' => $this->admissionDetails($admission),
            ], 200);
        });
    }

    // Discharge patient
    public function discharge(Admission $admission)
    {
        return DB::transaction(function () use ($admission) {

            $admission = Admission::query()
                ->lockForUpdate()
                ->findOrFail($admission->id);

            if ($admission->status !== 'admitted') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only admitted patients can be discharged.',
                ], 409);
            }

            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($admission->room_id);

            // Require an approved discharge plan
            $dischargePlan = $admission
                ->dischargePlan()
                ->lockForUpdate()
                ->first();

            if (
                !$dischargePlan ||
                $dischargePlan->status !== 'approved' ||
                !$dischargePlan->approved_by ||
                !$dischargePlan->approved_at
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'An approved discharge plan is required.',
                ], 409);
            }

            // Register administrative discharge
            $admission->update([
                'status' => 'discharged',
                'discharge_date' => now(),
            ]);

            // Release room capacity
            $this->syncRoomStatus($room);

            return response()->json([
                'success' => true,
                'message' => 'Patient discharged successfully.',
                'admission' => $this->admissionDetails($admission),
            ], 200);
        });
    }

    // Cancel an admission
    public function cancel(Admission $admission)
    {
        return DB::transaction(function () use ($admission) {

            $admission = Admission::query()
                ->lockForUpdate()
                ->findOrFail($admission->id);

            if ($admission->status !== 'admitted') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only active admissions can be cancelled.',
                ], 409);
            }

            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($admission->room_id);

            // Preserve medical records
            if ($this->hasRelatedRecords($admission)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot cancel an admission with related records.',
                ], 409);
            }

            $admission->update([
                'status' => 'cancelled',
                'discharge_date' => null,
            ]);

            $this->syncRoomStatus($room);

            return response()->json([
                'success' => true,
                'message' => 'Admission cancelled successfully.',
                'admission' => $this->admissionDetails($admission),
            ], 200);
        });
    }

    // Delete an unused cancelled admission
    public function destroy(Admission $admission)
    {
        return DB::transaction(function () use ($admission) {

            $admission = Admission::query()
                ->lockForUpdate()
                ->findOrFail($admission->id);

            if ($admission->status !== 'cancelled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only cancelled admissions can be deleted.',
                ], 409);
            }

            if ($this->hasRelatedRecords($admission)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete an admission with related records.',
                ], 409);
            }

            $admission->delete();

            return response()->json([
                'success' => true,
                'message' => 'Admission deleted successfully.',
            ], 200);
        });
    }

    // Check room availability
    private function validateRoomAvailability(Room $room): void
    {
        if (!$room->department()->where('is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'room_id' => [
                    'The room belongs to an inactive department.'
                ],
            ]);
        }

        if ($room->status === 'maintenance') {
            throw ValidationException::withMessages([
                'room_id' => [
                    'The room is currently under maintenance.'
                ],
            ]);
        }

        $activeAdmissions = $room->activeAdmissions()->count();

        if ($activeAdmissions >= $room->capacity) {
            throw ValidationException::withMessages([
                'room_id' => [
                    'The room has reached its maximum capacity.'
                ],
            ]);
        }
    }

    // Synchronize room status
    private function syncRoomStatus(Room $room): void
    {
        if ($room->status === 'maintenance') {
            return;
        }

        $activeAdmissions = $room->activeAdmissions()->count();

        $room->update([
            'status' => $activeAdmissions >= $room->capacity
                ? 'occupied'
                : 'available',
        ]);
    }

    // Check related records before cancelling or deleting
    private function hasRelatedRecords(Admission $admission): bool
    {
        return $admission->clinicalInstructions()->exists()
            || $admission->careTasks()->exists()
            || $admission->medicationRecords()->exists()
            || $admission->vitalSigns()->exists()
            || $admission->dischargePlan()->exists()
            || $admission->appointments()->exists()
            || $admission->aiAnalyses()->exists();
    }

    // Return administrative admission details
    private function admissionDetails(Admission $admission)
    {
        return Admission::query()
            ->select(self::ADMIN_FIELDS)
            ->with([
                'patient:id,first_name,last_name,medical_record_number',
                'room:id,department_id,room_number,capacity,status',
                'room.department:id,name',
                'doctor' => fn ($q) => $q->withTrashed()
                    ->select('id', 'first_name', 'last_name'),
                'admittedBy' => fn ($q) => $q->withTrashed()
                    ->select('id', 'first_name', 'last_name'),
                'dischargePlan:id,admission_id,status,approved_at',
            ])
            ->findOrFail($admission->id);
    }
}