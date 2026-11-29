<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class DepartmentController extends Controller
{
    // Display all departments
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'is_active' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Department::withCount([
            'rooms',
            'appointments',
            'admissions'
        ]);

        // Search
        if ($request->filled('search')) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('is_active')) {
            $query->where(
                'is_active',
                $request->boolean('is_active')
            );
        }

        $departments = $query
            ->orderBy('id', 'desc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Departments retrieved successfully.',
            'departments' => $departments,
        ], 200);
    }

    // Create a new department
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:departments,name',
            'description' => 'nullable|string',
            'location' => 'nullable|string|max:150',
            'is_active' => 'sometimes|boolean',
        ]);

        $validated['is_active'] =
            $validated['is_active'] ?? true;

        $department = Department::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Department created successfully.',
            'department' => $department,
        ], 201);
    }

    // Display a specific department
    public function show(Department $department)
    {
        $department->load('rooms');

        $department->loadCount([
            'rooms',
            'appointments',
            'admissions'
        ]);

        return response()->json([
            'success' => true,
            'department' => $department,
        ], 200);
    }

    // Update department
    public function update(
        Request $request,
        Department $department
    ) {
        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('departments', 'name')
                    ->ignore($department->id),
            ],
            'description' => 'sometimes|nullable|string',
            'location' => 'sometimes|nullable|string|max:150',
            'is_active' => 'sometimes|boolean',
        ]);

        $department->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Department updated successfully.',
            'department' => $department->fresh(),
        ], 200);
    }

    // Delete department
    public function destroy(Department $department)
    {
        if (
            $department->rooms()->exists() ||
            $department->appointments()->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete department with related records. Deactivate it instead.',
            ], 409);
        }

        try {
            $department->delete();
        } catch (QueryException $e) {
            if (
                (int) ($e->errorInfo[1] ?? 0) === 1451
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Department has related records and cannot be deleted.',
                ], 409);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Department deleted successfully.',
        ], 200);
    }
}