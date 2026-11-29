<?php

namespace App\Http\Controllers;

use App\Models\CareGroup;
use App\Models\Patient;
use App\Models\DischargePlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CareGroupController extends Controller
{
    // Display all care groups
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'patient_id' => 'nullable|integer|exists:patients,id',
            'is_active' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = CareGroup::query()
            ->with($this->relationships())
            ->withCount($this->counts());

        // Search
        if ($request->filled('search')) {

            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")

                    ->orWhereHas('patient', function ($p) use ($search) {

                        $p->where('first_name', 'like', "%{$search}%")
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

        // Filter by patient
        if ($request->filled('patient_id')) {

            $query->where(
                'patient_id',
                $validated['patient_id']
            );
        }

        // Filter by status
        if ($request->filled('is_active')) {

            $query->where(
                'is_active',
                $request->boolean('is_active')
            );
        }

        $groups = $query
            ->orderBy('id', 'desc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Care groups retrieved successfully.',
            'care_groups' => $groups,
        ], 200);
    }

    // Create a new care group
    public function store(Request $request)
    {
        $validated = $request->validate([

            'patient_id' => [
                'required',
                'integer',
                Rule::exists('patients', 'id')
                    ->whereNull('deleted_at'),
            ],

            'discharge_plan_id' =>
                'nullable|integer|exists:discharge_plans,id',

            'name' => 'required|string|max:150',

            'description' => 'nullable|string|max:5000',

            'start_date' => 'nullable|date_format:Y-m-d',

            'end_date' => 'nullable|date_format:Y-m-d',
        ]);

        return DB::transaction(function () use (
            $request,
            $validated
        ) {

            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($validated['patient_id']);

            // Validate care group dates
            $startDate = $validated['start_date']
                ?? today()->toDateString();

            $endDate = $validated['end_date'] ?? null;

            $this->validateDates(
                $startDate,
                $endDate
            );

            // Validate discharge plan
            if (!empty($validated['discharge_plan_id'])) {

                $this->validateDischargePlan(
                    $validated['discharge_plan_id'],
                    $patient->id
                );
            }

            // Create care group
            $group = CareGroup::create([

                'patient_id' => $patient->id,

                'discharge_plan_id' =>
                    $validated['discharge_plan_id'] ?? null,

                'created_by' => $request->user()->id,

                'name' => $validated['name'],

                'description' =>
                    $validated['description'] ?? null,

                'start_date' => $startDate,

                'end_date' => $endDate,

                'is_active' => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Care group created successfully.',
                'care_group' => $this->groupDetails($group),
            ], 201);

        }, 3);
    }

    // Display specific care group
    public function show(CareGroup $careGroup)
    {
        $group = $this->groupDetails($careGroup);

        // Load administrative membership information
        $group->load([
            'memberships' => function ($query) {

                $query->with([
                    'user' => fn ($q) => $q->withTrashed()
                        ->select(
                            'id',
                            'first_name',
                            'last_name',
                            'email',
                            'role',
                            'status'
                        ),
                ])->orderBy('id');
            },
        ]);

        return response()->json([
            'success' => true,
            'care_group' => $group,
        ], 200);
    }

    // Update care group
    public function update(
        Request $request,
        CareGroup $careGroup
    ) {
        $validated = $request->validate([

            'discharge_plan_id' =>
                'sometimes|nullable|integer|exists:discharge_plans,id',

            'name' =>
                'sometimes|required|string|max:150',

            'description' =>
                'sometimes|nullable|string|max:5000',

            'start_date' =>
                'sometimes|required|date_format:Y-m-d',

            'end_date' =>
                'sometimes|nullable|date_format:Y-m-d',

            'is_active' =>
                'sometimes|required|boolean',
        ]);

        return DB::transaction(function () use (
            $careGroup,
            $validated
        ) {

            // Lock care group
            $careGroup = CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($careGroup->id);

            // Merge existing and updated values
            $data = array_replace(
                $careGroup->getAttributes(),
                $validated
            );

            // Validate dates
            $this->validateDates(
                $data['start_date'] ?? null,
                $data['end_date'] ?? null
            );

            // Protect existing discharge plan history
            if (
                array_key_exists('discharge_plan_id', $validated)
                && $careGroup->discharge_plan_id !== null
                && (
                    $validated['discharge_plan_id'] === null
                    || (int) $validated['discharge_plan_id']
                        !== (int) $careGroup->discharge_plan_id
                )
                && $careGroup->homeCareTasks()->exists()
            ) {

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change the discharge plan for a group with existing care tasks.',
                ], 409);
            }

            // Validate discharge plan relationship
            if (!empty($data['discharge_plan_id'])) {

                $this->validateDischargePlan(
                    $data['discharge_plan_id'],
                    $careGroup->patient_id
                );
            }

            // Validate group activation
            if ((bool) $data['is_active']) {

                if (!Patient::query()
                    ->whereKey($careGroup->patient_id)
                    ->exists()) {

                    throw ValidationException::withMessages([
                        'is_active' => [
                            'The patient record is not available.'
                        ],
                    ]);
                }

                if (
                    !empty($data['end_date'])
                    && Carbon::parse($data['end_date'])
                        ->endOfDay()
                        ->isPast()
                ) {

                    throw ValidationException::withMessages([
                        'end_date' => [
                            'An active care group cannot have an expired end date.'
                        ],
                    ]);
                }
            }

            // Prevent deactivation with unfinished tasks
            if (
                $careGroup->is_active
                && !(bool) $data['is_active']
                && $this->hasUnfinishedTasks($careGroup)
            ) {

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot deactivate a care group with unfinished tasks.',
                ], 409);
            }

            $careGroup->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Care group updated successfully.',
                'care_group' => $this->groupDetails($careGroup),
            ], 200);

        }, 3);
    }

    // Deactivate care group without deleting history
    public function destroy(CareGroup $careGroup)
    {
        return DB::transaction(function () use ($careGroup) {

            $careGroup = CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($careGroup->id);

            if ($this->hasUnfinishedTasks($careGroup)) {

                return response()->json([
                    'success' => false,
                    'message' => 'Complete or cancel all pending tasks before deactivating this care group.',
                ], 409);
            }

            $careGroup->update([
                'is_active' => false,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Care group deactivated successfully.',
            ], 200);

        }, 3);
    }

    // Validate discharge plan
    private function validateDischargePlan(
        int $dischargePlanId,
        int $patientId
    ): void {

        $plan = DischargePlan::query()
            ->with('admission')
            ->findOrFail($dischargePlanId);

        // Ensure the plan belongs to the patient
        if (
            !$plan->admission ||
            (int) $plan->admission->patient_id !== $patientId
        ) {

            throw ValidationException::withMessages([
                'discharge_plan_id' => [
                    'The discharge plan does not belong to this patient.'
                ],
            ]);
        }

        // Ensure the plan is approved
        if (
            $plan->status !== 'approved'
            || !$plan->approved_by
            || !$plan->approved_at
        ) {

            throw ValidationException::withMessages([
                'discharge_plan_id' => [
                    'The discharge plan must be approved.'
                ],
            ]);
        }
    }

    // Validate start and end dates
    private function validateDates(
        $startDate,
        $endDate
    ): void {

        if (
            $startDate !== null
            && $endDate !== null
            && Carbon::parse($endDate)
                ->lt(Carbon::parse($startDate))
        ) {

            throw ValidationException::withMessages([
                'end_date' => [
                    'The end date must be on or after the start date.'
                ],
            ]);
        }
    }

    // Check pending and in-progress tasks
    private function hasUnfinishedTasks(
        CareGroup $careGroup
    ): bool {

        return $careGroup->homeCareTasks()
            ->whereIn('status', [
                'pending',
                'in_progress',
            ])
            ->exists();
    }

    // Load administrative relationships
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

            'dischargePlan:id,admission_id,status,approved_at',

            'createdBy' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),
        ];
    }

    // Calculate group statistics
    private function counts(): array
    {
        return [

            'memberships',

            'memberships as active_members_count' =>
                fn ($q) => $q->where('is_active', true),

            'homeCareTasks',

            'homeCareTasks as completed_tasks_count' =>
                fn ($q) => $q->where('status', 'completed'),

            'homeCareTasks as pending_tasks_count' =>
                fn ($q) => $q->where('status', 'pending'),

            'homeCareTasks as in_progress_tasks_count' =>
                fn ($q) => $q->where('status', 'in_progress'),

            'homeCareTasks as overdue_tasks_count' =>
                fn ($q) => $q
                    ->whereIn('status', [
                        'pending',
                        'in_progress',
                    ])
                    ->where('scheduled_at', '<', now()),
        ];
    }

    // Return group details
    private function groupDetails(CareGroup $careGroup)
    {
        return CareGroup::query()
            ->with($this->relationships())
            ->withCount($this->counts())
            ->findOrFail($careGroup->id);
    }
}