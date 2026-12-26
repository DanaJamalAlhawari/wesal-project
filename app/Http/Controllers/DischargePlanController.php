<?php

namespace App\Http\Controllers;

use App\Models\DischargePlan;
use App\Models\Admission;
use Illuminate\Http\Request;

class DischargePlanController extends Controller
{
    // Administrative fields only
    private const ADMIN_FIELDS = [
        'id',
        'admission_id',
        'created_by',
        'approved_by',
        'status',
        'approved_at',
        'updated_by',
        'discharge_instructions',
        'home_care_instructions',
        'follow_up_notes',
        'planned_discharge_date',
        'created_at',
        'updated_at',
    ];

    public function store(Request $request)
    {
        $data = $request->validate([
            'admission_id' => 'required|integer|exists:admissions,id',
            'discharge_instructions' => 'nullable|string',
            'home_care_instructions' => 'nullable|string',
            'follow_up_notes' => 'nullable|string',
            'planned_discharge_date' => 'nullable|date',
        ]);

        $admission = Admission::findOrFail($data['admission_id']);
        if (!$this->canManageAdmission($request, $admission)) {
            return $this->forbidden();
        }

        if ($admission->status !== 'admitted') {
            return response()->json(['success' => false, 'message' => 'Only an active admission can have a discharge plan.'], 409);
        }

        if (DischargePlan::where('admission_id', $admission->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'This admission already has a discharge plan. Update the existing plan.'], 409);
        }

        $plan = DischargePlan::create([
            ...$data,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
            'status' => 'draft',
        ]);

        return response()->json(['success' => true, 'discharge_plan' => $plan], 201);
    }

    public function update(Request $request, DischargePlan $dischargePlan)
    {
        if (!$this->canManagePlan($request, $dischargePlan)) {
            return $this->forbidden();
        }

        if ($dischargePlan->status === 'cancelled') {
            return response()->json(['success' => false, 'message' => 'A cancelled plan cannot be edited.'], 409);
        }

        $data = $request->validate([
            'discharge_instructions' => 'sometimes|nullable|string',
            'home_care_instructions' => 'sometimes|nullable|string',
            'follow_up_notes' => 'sometimes|nullable|string',
            'planned_discharge_date' => 'sometimes|nullable|date',
        ]);

        $data['updated_by'] = $request->user()->id;
        if ($dischargePlan->status === 'approved') {
            $data['status'] = 'pending_approval';
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }

        $dischargePlan->update($data);

        return response()->json(['success' => true, 'discharge_plan' => $dischargePlan->fresh()], 200);
    }

    public function submit(Request $request, DischargePlan $dischargePlan)
    {
        if (!$this->canManagePlan($request, $dischargePlan)) {
            return $this->forbidden();
        }

        if ($dischargePlan->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Only a draft plan can be submitted for approval.'], 409);
        }

        $dischargePlan->update([
            'status' => 'pending_approval',
            'updated_by' => $request->user()->id,
        ]);

        return response()->json(['success' => true, 'discharge_plan' => $dischargePlan->fresh()]);
    }

    public function approve(Request $request, DischargePlan $dischargePlan)
    {
        if (!$this->canManagePlan($request, $dischargePlan)) {
            return $this->forbidden();
        }

        if ($dischargePlan->status !== 'pending_approval') {
            return response()->json(['success' => false, 'message' => 'Only a submitted plan can be approved.'], 409);
        }

        $dischargePlan->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'updated_by' => $request->user()->id,
        ]);

        return response()->json(['success' => true, 'discharge_plan' => $dischargePlan->fresh()]);
    }

    public function cancel(Request $request, DischargePlan $dischargePlan)
    {
        if (!$this->canManagePlan($request, $dischargePlan)) {
            return $this->forbidden();
        }

        if ($dischargePlan->status === 'cancelled') {
            return response()->json(['success' => false, 'message' => 'This plan is already cancelled.'], 409);
        }

        $dischargePlan->update([
            'status' => 'cancelled',
            'approved_by' => null,
            'approved_at' => null,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json(['success' => true, 'discharge_plan' => $dischargePlan->fresh()]);
    }

    // Display all discharge plans
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',

            'status' =>
                'nullable|in:draft,pending_approval,approved,cancelled',

            'patient_id' =>
                'nullable|integer|exists:patients,id',

            'doctor_id' =>
                'nullable|integer|exists:users,id',

            'date_from' => 'nullable|date',

            'date_to' => 'nullable|date',

            'per_page' =>
                'nullable|integer|min:1|max:100',
        ]);

        if (
            !empty($validated['date_from']) &&
            !empty($validated['date_to'])
        ) {
            $request->validate([
                'date_to' => 'after_or_equal:date_from',
            ]);
        }

        $query = DischargePlan::query()
            ->select(self::ADMIN_FIELDS)
            ->with($this->relationships())
            ->withCount([
                'appointments',
                'careGroups',
            ]);

        // Search by patient name or medical record number
        if ($request->filled('search')) {

            $search = $validated['search'];

            $query->whereHas(
                'admission.patient',
                function ($q) use ($search) {

                    $q->where(function ($q) use ($search) {

                        $q->where(
                            'first_name',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'last_name',
                            'like',
                            "%{$search}%"
                        )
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
                }
            );
        }

        // Filter by plan status
        if ($request->filled('status')) {

            $query->where(
                'status',
                $validated['status']
            );
        }

        // Filter by patient
        if ($request->filled('patient_id')) {

            $query->whereHas(
                'admission',
                function ($q) use ($validated) {

                    $q->where(
                        'patient_id',
                        $validated['patient_id']
                    );
                }
            );
        }

        // Filter by doctor
        if ($request->filled('doctor_id')) {

            $query->whereHas(
                'admission',
                function ($q) use ($validated) {

                    $q->where(
                        'doctor_id',
                        $validated['doctor_id']
                    );
                }
            );
        }

        // Filter by planned discharge date
        if ($request->filled('date_from')) {

            $query->whereDate(
                'planned_discharge_date',
                '>=',
                $validated['date_from']
            );
        }

        if ($request->filled('date_to')) {

            $query->whereDate(
                'planned_discharge_date',
                '<=',
                $validated['date_to']
            );
        }

        $plans = $query
            ->latest('created_at')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Discharge plans retrieved successfully.',
            'discharge_plans' => $plans,
        ], 200);
    }

    // Display administrative details of a discharge plan
    public function show(DischargePlan $dischargePlan)
    {
        $plan = DischargePlan::query()
            ->select(self::ADMIN_FIELDS)
            ->with($this->relationships())
            ->withCount([
                'appointments',
                'careGroups',
            ])
            ->with([
                'appointments' => function ($q) {

                    $q->select([
                        'id',
                        'discharge_plan_id',
                        'patient_id',
                        'doctor_id',
                        'scheduled_at',
                        'status',
                    ])->orderBy('scheduled_at');
                },

                'careGroups' => function ($q) {

                    $q->select([
                        'id',
                        'discharge_plan_id',
                        'patient_id',
                        'name',
                        'is_active',
                    ]);
                },
            ])
            ->findOrFail($dischargePlan->id);

        return response()->json([
            'success' => true,
            'discharge_plan' => $plan,

            'ready_for_discharge' =>
                $plan->status === 'approved'
                && $plan->approved_by !== null
                && $plan->approved_at !== null
                && $plan->admission?->status === 'admitted',
        ], 200);
    }

    // Discharge management statistics
    public function statistics()
    {
        return response()->json([
            'success' => true,

            'statistics' => [

                'total_plans' =>
                    DischargePlan::count(),

                'draft' => DischargePlan::where(
                    'status',
                    'draft'
                )->count(),

                'pending_approval' => DischargePlan::where(
                    'status',
                    'pending_approval'
                )->count(),

                'approved' => DischargePlan::where(
                    'status',
                    'approved'
                )->count(),

                'cancelled' => DischargePlan::where(
                    'status',
                    'cancelled'
                )->count(),

                'ready_for_discharge' =>
                    $this->readyQuery()->count(),

                'active_admissions_without_plan' =>
                    Admission::where('status', 'admitted')
                        ->whereDoesntHave('dischargePlan')
                        ->count(),

                'planned_today' => DischargePlan::whereDate(
                    'planned_discharge_date',
                    today()
                )->whereIn('status', [
                    'draft',
                    'pending_approval',
                    'approved',
                ])->whereHas(
                    'admission',
                    fn ($q) => $q->where('status', 'admitted')
                )->count(),

                'discharged_today' => Admission::where(
                    'status',
                    'discharged'
                )->whereDate(
                    'discharge_date',
                    today()
                )->count(),
            ],
        ], 200);
    }

    // Active admissions with approved discharge plans
    public function readyForDischarge(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $plans = $this->readyQuery()
            ->select(self::ADMIN_FIELDS)
            ->with($this->relationships())
            ->withCount([
                'appointments',
                'careGroups',
            ])
            ->orderByRaw(
                'planned_discharge_date IS NULL'
            )
            ->orderBy('planned_discharge_date')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'ready_for_discharge' => $plans,
        ], 200);
    }

    // Plans waiting for medical approval
    public function pendingPlans(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $plans = DischargePlan::query()
            ->select(self::ADMIN_FIELDS)
            ->where('status', 'pending_approval')
            ->whereHas(
                'admission',
                fn ($q) => $q->where('status', 'admitted')
            )
            ->with($this->relationships())
            ->oldest('created_at')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'pending_plans' => $plans,
        ], 200);
    }

    // Active admissions without a discharge plan
    public function withoutPlan(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $admissions = Admission::query()
            ->select([
                'id',
                'patient_id',
                'room_id',
                'doctor_id',
                'admission_date',
                'status',
            ])
            ->where('status', 'admitted')
            ->whereDoesntHave('dischargePlan')
            ->with([
                'patient:id,first_name,last_name,medical_record_number',

                'room:id,department_id,room_number',

                'room.department:id,name',

                'doctor' => fn ($q) => $q
                    ->withTrashed()
                    ->select(
                        'id',
                        'first_name',
                        'last_name'
                    ),
            ])
            ->oldest('admission_date')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'admissions_without_plan' => $admissions,
        ], 200);
    }

    // Reusable query for administrative discharge readiness
    private function readyQuery()
    {
        return DischargePlan::query()
            ->where('status', 'approved')
            ->whereNotNull('approved_by')
            ->whereNotNull('approved_at')
            ->whereHas('admission', function ($q) {

                $q->where('status', 'admitted');
            });
    }

    // Load administrative relationships only
    private function relationships(): array
    {
        return [

            'admission:id,patient_id,room_id,doctor_id,admission_date,discharge_date,status',

            'admission.patient' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'medical_record_number'
                ),

            'admission.room:id,department_id,room_number',

            'admission.room.department:id,name',

            'admission.doctor' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),

            'createdBy' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),

            'approvedBy' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),
        ];
    }

    private function canManagePlan(Request $request, DischargePlan $plan): bool
    {
        return $this->canManageAdmission($request, $plan->admission);
    }

    private function canManageAdmission(Request $request, Admission $admission): bool
    {
        return $request->user()->role === 'admin'
            || (
                $request->user()->role === 'doctor'
                && (int) $admission->doctor_id === (int) $request->user()->id
            );
    }

    private function forbidden()
    {
        return response()->json([
            'success' => false,
            'message' => 'You do not have access to this discharge plan.',
        ], 403);
    }
}
