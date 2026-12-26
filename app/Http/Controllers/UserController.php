<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // Display all users
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'role' => 'nullable|in:admin,doctor,nurse,patient,caregiver',
            'status' => 'nullable|in:active,inactive,suspended',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = User::query();

        // Search
        if ($request->filled('search')) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereRaw(
                      "CONCAT(first_name, ' ', last_name) LIKE ?",
                      ["%{$search}%"]
                  );
            });
        }

        // Filter by role
        if ($request->filled('role')) {
            $query->where('role', $validated['role']);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $validated['status']);
        }

        $users = $query
            ->orderBy('id', 'desc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Users retrieved successfully.',
            'users' => $users,
        ], 200);
    }

    // Create a new user
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:72|confirmed',

            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
            'gender' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',

            'role' => 'required|in:admin,doctor,nurse,patient,caregiver',
            'status' => 'sometimes|in:active,inactive,suspended',

            'preferred_language' => 'sometimes|in:en,ar',
        ]);

        $user = new User();

        $user->first_name = $validated['first_name'];
        $user->last_name = $validated['last_name'];
        $user->email = $validated['email'];

        $user->password = Hash::make(
            $validated['password']
        );

        $user->phone = $validated['phone'] ?? null;
        $user->date_of_birth = $validated['date_of_birth'] ?? null;
        $user->gender = $validated['gender'] ?? null;
        $user->address = $validated['address'] ?? null;

        $user->role = $validated['role'];
        $user->status = $validated['status'] ?? 'active';

        $user->preferred_language =
            $validated['preferred_language'] ?? 'en';

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User created successfully.',
            'user' => $user,
        ], 201);
    }

    // Display a specific user
    public function show(User $user)
    {
        return response()->json([
            'success' => true,
            'user' => $user,
        ], 200);
    }

    // Update user
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'first_name' => 'sometimes|required|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'password' => 'sometimes|required|string|min:8|max:72|confirmed',

            'phone' => 'sometimes|nullable|string|max:20',
            'date_of_birth' => 'sometimes|nullable|date|before_or_equal:today',
            'gender' => 'sometimes|nullable|string|max:20',
            'address' => 'sometimes|nullable|string|max:255',

            'role' => 'sometimes|required|in:admin,doctor,nurse,patient,caregiver',
            'status' => 'sometimes|required|in:active,inactive,suspended',

            'preferred_language' => 'sometimes|required|in:en,ar',
        ]);

        // Prevent admin from disabling their own account
        if ($request->user()->id === $user->id) {
            if (
                isset($validated['role']) &&
                $validated['role'] !== 'admin'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot change your own admin role.',
                ], 403);
            }

            if (
                isset($validated['status']) &&
                $validated['status'] !== 'active'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot deactivate your own account.',
                ], 403);
            }
        }

        // Prevent changing roles linked to existing records
        if (
            isset($validated['role']) &&
            $validated['role'] !== $user->role
        ) {
            $hasRelatedRecords =
                $user->patient()->exists() ||
                $user->doctorAdmissions()->exists() ||
                $user->clinicalInstructions()->exists() ||
                $user->assignedCareTasks()->exists() ||
                $user->completedCareTasks()->exists() ||
                $user->medicationRecords()->exists() ||
                $user->vitalSigns()->exists() ||
                $user->appointments()->exists() ||
                $user->caregiverLinks()->exists() ||
                $user->careGroupMemberships()->exists();

            if ($hasRelatedRecords) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change role because the user has related records.',
                ], 409);
            }
        }

        return DB::transaction(function () use ($validated, $user) {

            // Check whether tokens should be revoked
            $revokeTokens =
                isset($validated['password']) ||
                (
                    isset($validated['role']) &&
                    $validated['role'] !== $user->role
                ) ||
                (
                    isset($validated['status']) &&
                    $validated['status'] !== $user->status
                ) ||
                (
                    isset($validated['email']) &&
                    $validated['email'] !== $user->email
                );

            // Update normal fields
            $user->fill(collect($validated)
                ->except(['role', 'status', 'password'])
                ->toArray());

            // Update password
            if (isset($validated['password'])) {
                $user->password = Hash::make(
                    $validated['password']
                );
            }

            // Update role
            if (isset($validated['role'])) {
                $user->role = $validated['role'];
            }

            // Update account status
            if (isset($validated['status'])) {
                $user->status = $validated['status'];
            }

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            // Revoke existing Sanctum tokens
            if ($revokeTokens) {
                $user->tokens()->delete();
            }

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully.',
                'user' => $user->fresh(),
            ], 200);
        });
    }

    // Soft delete user
    public function destroy(Request $request, User $user)
    {
        // Prevent deleting the currently logged-in admin
        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete your own account.',
            ], 403);
        }

        DB::transaction(function () use ($user) {

            // Disable user account
            $user->status = 'inactive';
            $user->save();

            // Revoke all access tokens
            $user->tokens()->delete();

            // Soft delete
            $user->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.',
        ], 200);
    }
}
