<?php

namespace App\Http\Controllers;

use App\Models\CareGroup;
use App\Models\CareGroupMember;
use App\Models\HomeCareTask;
use App\Models\PatientCaregiver;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HomeCareTaskController extends Controller
{
    public function myTasks(Request $request)
    {
        $filters = $request->validate([
            'status' => 'nullable|in:pending,in_progress,completed,cancelled',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = HomeCareTask::query()
            ->whereHas('assignedMember', function ($memberQuery) use ($request) {
                $memberQuery->where('user_id', $request->user()->id)
                    ->where('is_active', true)
                    ->whereHas('careGroup', function ($groupQuery) use ($request) {
                        $groupQuery->where('is_active', true)
                            ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
                            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
                            ->whereHas('patient.caregiverLinks', function ($linkQuery) use ($request) {
                                $linkQuery->where('caregiver_id', $request->user()->id)
                                    ->where('is_active', true)
                                    ->where(function ($dateQuery) {
                                        $dateQuery->whereNull('valid_from')
                                            ->orWhere('valid_from', '<=', now());
                                    })
                                    ->where(function ($dateQuery) {
                                        $dateQuery->whereNull('valid_until')
                                            ->orWhere('valid_until', '>=', now());
                                    });
                            });
                    });
            })
            ->with($this->relationships());

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $tasks = $query->orderBy('scheduled_at')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();
        $tasks->through(fn ($task) => $this->formatTask($task));

        return response()->json(['success' => true, 'home_care_tasks' => $tasks]);
    }

    public function startMyTask(Request $request, HomeCareTask $homeCareTask)
    {
        return DB::transaction(function () use ($request, $homeCareTask) {
            $homeCareTask = HomeCareTask::lockForUpdate()->findOrFail($homeCareTask->id);
            if ($request->user()->role !== 'admin' && !$this->isAssignedCaregiver($request, $homeCareTask)) {
                return response()->json(['success' => false, 'message' => 'This task is not assigned to you.'], 403);
            }

            if ($homeCareTask->status !== 'pending') {
                return response()->json(['success' => false, 'message' => 'Only pending tasks can be started.'], 409);
            }

            $homeCareTask->update(['status' => 'in_progress']);
            return response()->json(['success' => true, 'home_care_task' => $this->taskDetails($homeCareTask)]);
        });
    }

    public function completeMyTask(Request $request, HomeCareTask $homeCareTask)
    {
        return DB::transaction(function () use ($request, $homeCareTask) {
            $homeCareTask = HomeCareTask::lockForUpdate()->findOrFail($homeCareTask->id);
            if ($request->user()->role !== 'admin' && !$this->isAssignedCaregiver($request, $homeCareTask)) {
                return response()->json(['success' => false, 'message' => 'This task is not assigned to you.'], 403);
            }

            if (!in_array($homeCareTask->status, ['pending', 'in_progress'], true)) {
                return response()->json(['success' => false, 'message' => 'This task cannot be completed in its current status.'], 409);
            }

            $data = $request->validate(['completion_notes' => 'nullable|string|max:5000']);
            $homeCareTask->update([
                'status' => 'completed',
                'completed_by' => $request->user()->id,
                'completed_at' => now(),
                'completion_notes' => $data['completion_notes'] ?? null,
            ]);

            return response()->json(['success' => true, 'home_care_task' => $this->taskDetails($homeCareTask)]);
        });
    }

    // Display all home care tasks
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',

            'care_group_id' =>
                'nullable|integer|exists:care_groups,id',

            'assigned_member_id' =>
                'nullable|integer|exists:care_group_members,id',

            'status' =>
                'nullable|in:pending,in_progress,completed,cancelled',

            'priority' =>
                'nullable|in:low,medium,high,urgent',

            'overdue' => 'nullable|boolean',

            'unassigned' => 'nullable|boolean',

            'date' => 'nullable|date_format:Y-m-d',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = HomeCareTask::query()
            ->with($this->relationships());

        // Search
        if ($request->filled('search')) {

            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->where('title', 'like', "%{$search}%")

                    ->orWhereHas(
                        'careGroup',
                        function ($g) use ($search) {
                            $g->where(
                                'name',
                                'like',
                                "%{$search}%"
                            );
                        }
                    )

                    ->orWhereHas(
                        'assignedMember.user',
                        function ($u) use ($search) {
                            $u->where(
                                'first_name',
                                'like',
                                "%{$search}%"
                            )->orWhere(
                                'last_name',
                                'like',
                                "%{$search}%"
                            );
                        }
                    );
            });
        }

        // Filters
        foreach ([
            'care_group_id',
            'assigned_member_id',
            'status',
            'priority',
        ] as $field) {

            if ($request->filled($field)) {
                $query->where(
                    $field,
                    $validated[$field]
                );
            }
        }

        // Overdue tasks
        if ($request->boolean('overdue')) {

            $query->whereIn('status', [
                'pending',
                'in_progress',
            ])->where('scheduled_at', '<', now());
        }

        // Unassigned tasks
        if ($request->boolean('unassigned')) {

            $query->whereNull('assigned_member_id')
                ->whereIn('status', [
                    'pending',
                    'in_progress',
                ]);
        }

        // Filter by date
        if ($request->filled('date')) {

            $query->whereDate(
                'scheduled_at',
                $validated['date']
            );
        }

        $tasks = $query
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        $tasks->through(
            fn ($task) => $this->formatTask($task)
        );

        return response()->json([
            'success' => true,
            'message' => 'Home care tasks retrieved successfully.',
            'home_care_tasks' => $tasks,
        ], 200);
    }

    // Create a new home care task
    public function store(Request $request)
    {
        $validated = $request->validate([

            'care_group_id' =>
                'required|integer|exists:care_groups,id',

            'assigned_member_id' =>
                'nullable|integer|exists:care_group_members,id',

            'title' => 'required|string|max:200',

            'description' => 'nullable|string|max:5000',

            'priority' => 'sometimes|in:low,medium,high',

            'scheduled_at' => 'required|date|after:now',
        ]);

        return DB::transaction(function () use (
            $request,
            $validated
        ) {

            // Lock care group
            $group = CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($validated['care_group_id']);

            $this->validateCareGroup($group);

            $this->validateScheduledDate(
                $group,
                $validated['scheduled_at']
            );

            // Validate assigned member
            if (!empty($validated['assigned_member_id'])) {

                $this->validateMember(
                    $group,
                    $validated['assigned_member_id'],
                    $validated['scheduled_at']
                );
            }

            $task = HomeCareTask::create([

                'care_group_id' => $group->id,

                'assigned_member_id' =>
                    $validated['assigned_member_id'] ?? null,

                'created_by' => $request->user()->id,

                'title' => $validated['title'],

                'description' =>
                    $validated['description'] ?? null,

                'priority' =>
                    $validated['priority'] ?? 'medium',

                'scheduled_at' =>
                    $validated['scheduled_at'],

                'status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Home care task created successfully.',
                'home_care_task' =>
                    $this->taskDetails($task),
            ], 201);

        }, 3);
    }

    // Display a specific task
    public function show(HomeCareTask $homeCareTask)
    {
        return response()->json([
            'success' => true,
            'home_care_task' =>
                $this->taskDetails($homeCareTask),
        ], 200);
    }

    // Update pending task information
    public function update(
        Request $request,
        HomeCareTask $homeCareTask
    ) {
        $validated = $request->validate([

            'title' =>
                'sometimes|required|string|max:200',

            'description' =>
                'sometimes|nullable|string|max:5000',

            'priority' =>
                'sometimes|required|in:low,medium,high',

            'scheduled_at' =>
                'sometimes|required|date|after:now',
        ]);

        return DB::transaction(function () use (
            $homeCareTask,
            $validated
        ) {

            $group = CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->care_group_id);

            $homeCareTask = HomeCareTask::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->id);

            if ($homeCareTask->status !== 'pending') {

                return response()->json([
                    'success' => false,
                    'message' => 'Only pending tasks can be edited.',
                ], 409);
            }

            $this->validateCareGroup($group);

            // Check scheduled date
            $scheduledAt = $validated['scheduled_at']
                ?? $homeCareTask->scheduled_at;

            $this->validateScheduledDate(
                $group,
                $scheduledAt
            );

            // Validate current member authorization
            if ($homeCareTask->assigned_member_id !== null) {

                $this->validateMember(
                    $group,
                    $homeCareTask->assigned_member_id,
                    $scheduledAt
                );
            }

            $homeCareTask->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Home care task updated successfully.',
                'home_care_task' =>
                    $this->taskDetails($homeCareTask),
            ], 200);

        }, 3);
    }

    // Assign or reassign task
    public function assign(
        Request $request,
        HomeCareTask $homeCareTask
    ) {
        $validated = $request->validate([
            'assigned_member_id' =>
                'required|integer|exists:care_group_members,id',
        ]);

        return DB::transaction(function () use (
            $homeCareTask,
            $validated
        ) {

            $group = CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->care_group_id);

            $homeCareTask = HomeCareTask::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->id);

            if ($homeCareTask->status !== 'pending') {

                return response()->json([
                    'success' => false,
                    'message' => 'Only pending tasks can be assigned or reassigned.',
                ], 409);
            }

            $this->validateCareGroup($group);

            $this->validateScheduledDate(
                $group,
                $homeCareTask->scheduled_at
            );

            $this->validateMember(
                $group,
                $validated['assigned_member_id'],
                $homeCareTask->scheduled_at
            );

            $homeCareTask->update([
                'assigned_member_id' =>
                    $validated['assigned_member_id'],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Task assigned successfully.',
                'home_care_task' =>
                    $this->taskDetails($homeCareTask),
            ], 200);

        }, 3);
    }

    // Remove task assignment
    public function unassign(HomeCareTask $homeCareTask)
    {
        return DB::transaction(function () use (
            $homeCareTask
        ) {

            CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->care_group_id);

            $homeCareTask = HomeCareTask::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->id);

            if ($homeCareTask->status !== 'pending') {

                return response()->json([
                    'success' => false,
                    'message' => 'Only pending tasks can be unassigned.',
                ], 409);
            }

            $homeCareTask->update([
                'assigned_member_id' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Task unassigned successfully.',
                'home_care_task' =>
                    $this->taskDetails($homeCareTask),
            ], 200);

        }, 3);
    }

    // Cancel task instead of permanently deleting it
    public function destroy(HomeCareTask $homeCareTask)
    {
        return DB::transaction(function () use (
            $homeCareTask
        ) {

            CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->care_group_id);

            $homeCareTask = HomeCareTask::query()
                ->lockForUpdate()
                ->findOrFail($homeCareTask->id);

            if ($homeCareTask->status === 'cancelled') {

                return response()->json([
                    'success' => true,
                    'message' => 'Task is already cancelled.',
                ], 200);
            }

            if ($homeCareTask->status === 'completed') {

                return response()->json([
                    'success' => false,
                    'message' => 'Completed tasks cannot be cancelled.',
                ], 409);
            }

            $homeCareTask->update([
                'status' => 'cancelled',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Home care task cancelled successfully.',
            ], 200);

        }, 3);
    }

    // Home care task statistics
    public function statistics(Request $request)
    {
        $validated = $request->validate([
            'care_group_id' =>
                'nullable|integer|exists:care_groups,id',
        ]);

        $query = HomeCareTask::query();

        if ($request->filled('care_group_id')) {

            $query->where(
                'care_group_id',
                $validated['care_group_id']
            );
        }

        $total = (clone $query)->count();

        $completed = (clone $query)
            ->where('status', 'completed')
            ->count();

        $cancelled = (clone $query)
            ->where('status', 'cancelled')
            ->count();

        $eligibleTasks = $total - $cancelled;

        return response()->json([
            'success' => true,

            'statistics' => [

                'total' => $total,

                'pending' => (clone $query)
                    ->where('status', 'pending')
                    ->count(),

                'in_progress' => (clone $query)
                    ->where('status', 'in_progress')
                    ->count(),

                'completed' => $completed,

                'cancelled' => $cancelled,

                'overdue' => (clone $query)
                    ->whereIn('status', [
                        'pending',
                        'in_progress',
                    ])
                    ->where('scheduled_at', '<', now())
                    ->count(),

                'unassigned' => (clone $query)
                    ->whereNull('assigned_member_id')
                    ->whereIn('status', [
                        'pending',
                        'in_progress',
                    ])
                    ->count(),

                'completion_rate' => $eligibleTasks > 0
                    ? round(
                        ($completed / $eligibleTasks) * 100,
                        2
                    )
                    : 0,
            ],
        ], 200);
    }

    // Display overdue tasks
    public function overdue(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',

            'care_group_id' =>
                'nullable|integer|exists:care_groups,id',
        ]);

        $query = HomeCareTask::query()
            ->with($this->relationships())
            ->whereIn('status', [
                'pending',
                'in_progress',
            ])
            ->where('scheduled_at', '<', now());

        if ($request->filled('care_group_id')) {

            $query->where(
                'care_group_id',
                $validated['care_group_id']
            );
        }

        $tasks = $query
            ->oldest('scheduled_at')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        $tasks->through(
            fn ($task) => $this->formatTask($task)
        );

        return response()->json([
            'success' => true,
            'overdue_tasks' => $tasks,
        ], 200);
    }

    // Display unassigned tasks
    public function unassigned(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',

            'care_group_id' =>
                'nullable|integer|exists:care_groups,id',
        ]);

        $query = HomeCareTask::query()
            ->with($this->relationships())
            ->whereNull('assigned_member_id')
            ->whereIn('status', [
                'pending',
                'in_progress',
            ]);

        if ($request->filled('care_group_id')) {

            $query->where(
                'care_group_id',
                $validated['care_group_id']
            );
        }

        $tasks = $query
            ->orderBy('scheduled_at')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        $tasks->through(
            fn ($task) => $this->formatTask($task)
        );

        return response()->json([
            'success' => true,
            'unassigned_tasks' => $tasks,
        ], 200);
    }

    // ==========================================
    // PRIVATE HELPER METHODS
    // ==========================================

    // Validate care group
    private function validateCareGroup(CareGroup $group): void
    {
        if (!$group->is_active) {

            throw ValidationException::withMessages([
                'care_group_id' => [
                    'The care group is inactive.'
                ],
            ]);
        }

        if (!$group->patient()->exists()) {

            throw ValidationException::withMessages([
                'care_group_id' => [
                    'The patient record is not available.'
                ],
            ]);
        }

        if (
            $group->end_date !== null
            && $group->end_date->copy()->endOfDay()->isPast()
        ) {

            throw ValidationException::withMessages([
                'care_group_id' => [
                    'The care group has expired.'
                ],
            ]);
        }
    }

    // Validate task scheduling dates
    private function validateScheduledDate(
        CareGroup $group,
        $scheduledAt
    ): void {

        $scheduledAt = Carbon::parse($scheduledAt);

        if (
            $group->start_date !== null
            && $scheduledAt->lt(
                $group->start_date->copy()->startOfDay()
            )
        ) {

            throw ValidationException::withMessages([
                'scheduled_at' => [
                    'Task cannot be scheduled before the care group starts.'
                ],
            ]);
        }

        if (
            $group->end_date !== null
            && $scheduledAt->gt(
                $group->end_date->copy()->endOfDay()
            )
        ) {

            throw ValidationException::withMessages([
                'scheduled_at' => [
                    'Task cannot be scheduled after the care group ends.'
                ],
            ]);
        }
    }

    // Validate assigned member
    private function validateMember(
        CareGroup $group,
        int $memberId,
        $scheduledAt
    ): void {

        $member = CareGroupMember::query()
            ->whereKey($memberId)
            ->where('care_group_id', $group->id)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (!$member) {

            throw ValidationException::withMessages([
                'assigned_member_id' => [
                    'The selected member is not active or does not belong to this group.'
                ],
            ]);
        }

        $user = $member->user()
            ->where('role', 'caregiver')
            ->where('status', 'active')
            ->lockForUpdate()
            ->first();

        if (!$user) {

            throw ValidationException::withMessages([
                'assigned_member_id' => [
                    'The selected family account is not active.'
                ],
            ]);
        }

        $authorization = PatientCaregiver::query()
            ->where('patient_id', $group->patient_id)
            ->where('caregiver_id', $member->user_id)
            ->lockForUpdate()
            ->first();

        if (
            !$authorization
            || !$authorization->isAuthorizationValid()
        ) {

            throw ValidationException::withMessages([
                'assigned_member_id' => [
                    'The selected member has no valid patient authorization.'
                ],
            ]);
        }

        // Ensure authorization covers the scheduled time
        $scheduledAt = Carbon::parse($scheduledAt);

        if (
            $authorization->valid_from !== null
            && $scheduledAt->lt($authorization->valid_from)
        ) {

            throw ValidationException::withMessages([
                'assigned_member_id' => [
                    'Authorization is not valid at the scheduled time.'
                ],
            ]);
        }

        if (
            $authorization->valid_until !== null
            && $scheduledAt->gt($authorization->valid_until)
        ) {

            throw ValidationException::withMessages([
                'assigned_member_id' => [
                    'Caregiver authorization expires before the scheduled task.'
                ],
            ]);
        }
    }

    // Load relationships
    private function relationships(): array
    {
        return [

            'careGroup:id,patient_id,name,is_active,start_date,end_date',

            'careGroup.patient' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'medical_record_number'
                ),

            'assignedMember:id,care_group_id,user_id,member_role,is_active',

            'assignedMember.user' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'role',
                    'status'
                ),

            'createdBy' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),

            'completedBy' => fn ($q) => $q
                ->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),
        ];
    }

    // Format task without exposing clinical notes
    private function formatTask(HomeCareTask $task): HomeCareTask
    {
        $task->setAttribute(
            'is_overdue',
            $task->isOverdue()
        );

        $task->setAttribute(
            'is_assigned',
            $task->assigned_member_id !== null
        );

        $task->makeHidden([
            'completion_notes',
        ]);

        return $task;
    }

    // Return task details
    private function taskDetails(
        HomeCareTask $homeCareTask
    ): HomeCareTask {

        $task = HomeCareTask::query()
            ->with($this->relationships())
            ->findOrFail($homeCareTask->id);

        return $this->formatTask($task);
    }

    private function isAssignedCaregiver(Request $request, HomeCareTask $task): bool
    {
        $authorization = $task->careGroup
            ? PatientCaregiver::query()
                ->where('patient_id', $task->careGroup->patient_id)
                ->where('caregiver_id', $request->user()->id)
                ->first()
            : null;

        return $request->user()->role === 'caregiver'
            && $task->assignedMember !== null
            && (int) $task->assignedMember->user_id === (int) $request->user()->id
            && $task->assignedMember->is_active
            && $task->careGroup !== null
            && $task->careGroup->is_active
            && $task->careGroup->patient()->exists()
            && ($task->careGroup->start_date === null || $task->careGroup->start_date->lte(today()))
            && ($task->careGroup->end_date === null || $task->careGroup->end_date->gte(today()))
            && $authorization !== null
            && $authorization->isAuthorizationValid();
    }
}
