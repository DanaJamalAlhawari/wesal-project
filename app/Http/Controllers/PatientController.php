<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    // Administrative fields only
    private const ADMIN_FIELDS = [
        'id',
        'user_id',
        'medical_record_number',
        'first_name',
        'last_name',
        'national_id',
        'date_of_birth',
        'gender',
        'phone',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'created_at',
        'updated_at',
    ];

    // Display all patients
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'gender' => 'nullable|in:male,female',
            'admission_status' => 'nullable|in:admitted,discharged,cancelled',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Patient::query()
            ->select(self::ADMIN_FIELDS)
            ->with('user:id,first_name,last_name,email,role,status')
            ->withCount([
                'admissions',
                'appointments',
                'caregivers',
            ]);

        // Search
        if ($request->filled('search')) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereRaw(
                      "CONCAT(first_name, ' ', last_name) LIKE ?",
                      ["%{$search}%"]
                  );
            });
        }

        // Filter by gender
        if ($request->filled('gender')) {
            $query->where('gender', $validated['gender']);
        }

        // Filter by admission status
        if ($request->filled('admission_status')) {
            $query->whereHas('admissions', function ($q) use ($validated) {
                $q->where('status', $validated['admission_status']);
            });
        }

        $patients = $query
            ->orderBy('id', 'desc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Patients retrieved successfully.',
            'patients' => $patients,
        ], 200);
    }

    // Create a new patient
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'patient')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
                Rule::unique('patients', 'user_id'),
            ],

            'medical_record_number' =>
                'required|string|max:50|unique:patients,medical_record_number',

            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',

            'national_id' =>
                'nullable|string|max:30|unique:patients,national_id',

            'date_of_birth' =>
                'required|date|before_or_equal:today',

            'gender' => 'nullable|in:male,female',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',

            'emergency_contact_name' =>
                'nullable|string|max:150',

            'emergency_contact_phone' =>
                'nullable|string|max:20',
        ]);

        $patient = Patient::create($validated);

        $patient = Patient::query()
            ->select(self::ADMIN_FIELDS)
            ->with('user:id,first_name,last_name,email,role,status')
            ->findOrFail($patient->id);

        return response()->json([
            'success' => true,
            'message' => 'Patient created successfully.',
            'patient' => $patient,
        ], 201);
    }

    // Display a specific patient
    public function show(Patient $patient)
    {
        $patient = Patient::query()
            ->select(self::ADMIN_FIELDS)
            ->with([
                'user:id,first_name,last_name,email,role,status',

                'admissions' => function ($query) {
                    $query->select([
                        'id',
                        'patient_id',
                        'room_id',
                        'doctor_id',
                        'admission_date',
                        'discharge_date',
                        'status',
                    ])->with([
                        'room:id,department_id,room_number',
                        'room.department:id,name',
                        'doctor:id,first_name,last_name',
                    ])->latest('admission_date');
                },

                'appointments' => function ($query) {
                    $query->select([
                        'id',
                        'patient_id',
                        'doctor_id',
                        'department_id',
                        'scheduled_at',
                        'status',
                    ])->latest('scheduled_at');
                },

                'caregiverLinks' => function ($query) {
                    $query->with(
                        'caregiver:id,first_name,last_name,email'
                    );
                },
            ])
            ->withCount([
                'admissions',
                'appointments',
                'caregivers',
                'careGroups',
            ])
            ->findOrFail($patient->id);

        return response()->json([
            'success' => true,
            'patient' => $patient,
        ], 200);
    }

    // Update patient
    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'user_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'patient')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
                Rule::unique('patients', 'user_id')
                    ->ignore($patient->id),
            ],

            'medical_record_number' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('patients', 'medical_record_number')
                    ->ignore($patient->id),
            ],

            'first_name' => 'sometimes|required|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',

            'national_id' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
                Rule::unique('patients', 'national_id')
                    ->ignore($patient->id),
            ],

            'date_of_birth' =>
                'sometimes|required|date|before_or_equal:today',

            'gender' => 'sometimes|nullable|in:male,female',
            'phone' => 'sometimes|nullable|string|max:20',
            'address' => 'sometimes|nullable|string|max:255',

            'emergency_contact_name' =>
                'sometimes|nullable|string|max:150',

            'emergency_contact_phone' =>
                'sometimes|nullable|string|max:20',
        ]);

        return DB::transaction(function () use ($patient, $validated) {

            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($patient->id);

            // Prevent changing an already linked patient account
            if (
                array_key_exists('user_id', $validated)
                && $patient->user_id !== null
                && (
                    $validated['user_id'] === null
                    || (int) $validated['user_id'] !== (int) $patient->user_id
                )
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change an already linked patient account.',
                ], 409);
            }

            // Preserve the medical record number after admissions exist
            if (
                isset($validated['medical_record_number'])
                && $validated['medical_record_number']
                    !== $patient->medical_record_number
                && $patient->admissions()->exists()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change the medical record number after admissions exist.',
                ], 409);
            }

            $patient->update($validated);

            $updatedPatient = Patient::query()
                ->select(self::ADMIN_FIELDS)
                ->with('user:id,first_name,last_name,email,role,status')
                ->findOrFail($patient->id);

            return response()->json([
                'success' => true,
                'message' => 'Patient updated successfully.',
                'patient' => $updatedPatient,
            ], 200);
        });
    }

    // Soft delete patient
    public function destroy(Patient $patient)
    {
        return DB::transaction(function () use ($patient) {

            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($patient->id);

            // Check for active admissions
            if (
                $patient->admissions()
                    ->where('status', 'admitted')
                    ->exists()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete a patient with an active admission.',
                ], 409);
            }

            // Preserve medical and care history
            $hasRelatedRecords =
                $patient->admissions()->exists() ||
                $patient->appointments()->exists() ||
                $patient->caregiverLinks()->exists() ||
                $patient->careGroups()->exists() ||
                $patient->aiAnalyses()->exists();

            if ($hasRelatedRecords) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete a patient with related medical or care records.',
                ], 409);
            }

            // Soft delete
            $patient->delete();

            return response()->json([
                'success' => true,
                'message' => 'Patient deleted successfully.',
            ], 200);
        });
    }
}