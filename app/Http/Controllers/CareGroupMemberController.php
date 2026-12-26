<?php

namespace App\Http\Controllers;

use App\Models\CareGroup;
use App\Models\CareGroupMember;
use App\Models\PatientCaregiver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CareGroupMemberController extends Controller
{
    // Display all care group members
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'care_group_id' => 'nullable|integer|exists:care_groups,id',
            'user_id' => 'nullable|integer|exists:users,id',
            'member_role' => 'nullable|in:coordinator,member',
            'is_active' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = CareGroupMember::query()
            ->with($this->relationships())
            ->withCount($this->counts());

        // Search
        if ($request->filled('search')) {

            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->whereHas('user', function ($u) use ($search) {

                    $u->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhereRaw(
                          "CONCAT(first_name, ' ', last_name) LIKE ?",
                          ["%{$search}%"]
                      );

                })->orWhereHas(
                    'careGroup',
                    function ($g) use ($search) {
                        $g->where('name', 'like', "%{$search}%");
                    }
                );
            });
        }

        // Filters
        foreach ([
            'care_group_id',
            'user_id',
            'member_role',
        ] as $field) {

            if ($request->filled($field)) {
                $query->where($field, $validated[$field]);
            }
        }

        // Filter by membership status
        if ($request->filled('is_active')) {

            $query->where(
                'is_active',
                $request->boolean('is_active')
            );
        }

        $members = $query
            ->orderBy('id', 'desc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Care group members retrieved successfully.',
            'care_group_members' => $members,
        ], 200);
    }

    // Add a new member
    public function store(Request $request)
    {
        $validated = $request->validate([

            'care_group_id' =>
                'required|integer|exists:care_groups,id',

            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'caregiver')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],

            'member_role' =>
                'sometimes|in:coordinator,member',
        ]);

        return DB::transaction(function () use ($validated) {

            // Lock care group
            $group = CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($validated['care_group_id']);

            // Validate care group
            $this->validateCareGroup($group);

            // Lock caregiver user
            $user = User::query()
                ->where('role', 'caregiver')
                ->where('status', 'active')
                ->lockForUpdate()
                ->findOrFail($validated['user_id']);

            // Check patient authorization
            $this->validateCaregiverAuthorization(
                $group,
                $user->id
            );

            // Prevent duplicate memberships
            $existingMembership = CareGroupMember::query()
                ->where('care_group_id', $group->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($existingMembership) {

                return response()->json([
                    'success' => false,
                    'message' => 'This user is already linked to the care group. Update the existing membership instead.',
                ], 409);
            }

            // Create membership
            $member = CareGroupMember::create([
                'care_group_id' => $group->id,
                'user_id' => $user->id,

                'member_role' =>
                    $validated['member_role'] ?? 'member',

                'joined_at' => now(),
                'is_active' => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Member added successfully.',
                'care_group_member' =>
                    $this->memberDetails($member),
            ], 201);

        }, 3);
    }

    // Display a specific member
    public function show(CareGroupMember $careGroupMember)
    {
        return response()->json([
            'success' => true,
            'care_group_member' =>
                $this->memberDetails($careGroupMember),
        ], 200);
    }

    // Update membership
    public function update(
        Request $request,
        CareGroupMember $careGroupMember
    ) {
        $validated = $request->validate([

            'member_role' =>
                'sometimes|required|in:coordinator,member',

            'is_active' =>
                'sometimes|required|boolean',
        ]);

        return DB::transaction(function () use (
            $careGroupMember,
            $validated
        ) {

            // Lock care group
            $group = CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($careGroupMember->care_group_id);

            // Lock membership
            $careGroupMember = CareGroupMember::query()
                ->lockForUpdate()
                ->findOrFail($careGroupMember->id);

            $isActive = array_key_exists(
                'is_active',
                $validated
            )
                ? (bool) $validated['is_active']
                : $careGroupMember->is_active;

            // Validate active membership
            if ($isActive) {

                $this->validateCareGroup($group);

                $user = User::query()
                    ->where('role', 'caregiver')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->find($careGroupMember->user_id);

                if (!$user) {

                    throw ValidationException::withMessages([
                        'is_active' => [
                            'The family account is not active or valid.'
                        ],
                    ]);
                }

                $this->validateCaregiverAuthorization(
                    $group,
                    $user->id
                );
            }

            // Prevent deactivation with unfinished tasks
            if (
                $careGroupMember->is_active
                && !$isActive
                && $this->hasUnfinishedTasks($careGroupMember)
            ) {

                return response()->json([
                    'success' => false,
                    'message' => 'Reassign or cancel unfinished tasks before deactivating this member.',
                ], 409);
            }

            $careGroupMember->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Membership updated successfully.',
                'care_group_member' =>
                    $this->memberDetails($careGroupMember),
            ], 200);

        }, 3);
    }

    // Deactivate membership without deleting history
    public function destroy(CareGroupMember $careGroupMember)
    {
        return DB::transaction(function () use (
            $careGroupMember
        ) {

            CareGroup::query()
                ->lockForUpdate()
                ->findOrFail($careGroupMember->care_group_id);

            $careGroupMember = CareGroupMember::query()
                ->lockForUpdate()
                ->findOrFail($careGroupMember->id);

            if ($this->hasUnfinishedTasks($careGroupMember)) {

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot remove a member with unfinished care tasks.',
                ], 409);
            }

            $careGroupMember->update([
                'is_active' => false,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Member deactivated successfully.',
            ], 200);

        }, 3);
    }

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
            $group->start_date !== null
            && $group->start_date->gt(today())
        ) {

            throw ValidationException::withMessages([
                'care_group_id' => [
                    'The care group has not started yet.'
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

    // Check patient caregiver authorization
    private function validateCaregiverAuthorization(
        CareGroup $group,
        int $userId
    ): void {

        $authorization = PatientCaregiver::query()
            ->where('patient_id', $group->patient_id)
            ->where('caregiver_id', $userId)
            ->lockForUpdate()
            ->first();

        if (
            !$authorization
            || !$authorization->isAuthorizationValid()
        ) {

            throw ValidationException::withMessages([
                'user_id' => [
                    'This family member does not have a valid authorization for this patient.'
                ],
            ]);
        }
    }

    // Check unfinished tasks
    private function hasUnfinishedTasks(
        CareGroupMember $member
    ): bool {

        return $member->assignedTasks()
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

            'careGroup:id,patient_id,name,is_active,start_date,end_date',

            'careGroup.patient' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'medical_record_number'
                ),

            'user' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'email',
                    'role',
                    'status'
                ),
        ];
    }

    // Calculate member statistics
    private function counts(): array
    {
        return [

            'assignedTasks',

            'assignedTasks as completed_tasks_count' =>
                fn ($q) => $q->where('status', 'completed'),

            'assignedTasks as pending_tasks_count' =>
                fn ($q) => $q->where('status', 'pending'),

            'assignedTasks as in_progress_tasks_count' =>
                fn ($q) => $q->where('status', 'in_progress'),

            'assignedTasks as overdue_tasks_count' =>
                fn ($q) => $q
                    ->whereIn('status', [
                        'pending',
                        'in_progress',
                    ])
                    ->where('scheduled_at', '<', now()),
        ];
    }

    // Return member details
    private function memberDetails(CareGroupMember $member)
    {
        return CareGroupMember::query()
            ->with($this->relationships())
            ->withCount($this->counts())
            ->findOrFail($member->id);
    }
}
