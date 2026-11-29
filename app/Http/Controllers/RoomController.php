<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    // Display all rooms
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'department_id' => 'nullable|integer|exists:departments,id',
            'status' => 'nullable|in:available,occupied,maintenance',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Room::with('department')
            ->withCount([
                'admissions',
                'activeAdmissions'
            ]);

        // Search
        if ($request->filled('search')) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                  ->orWhere('room_type', 'like', "%{$search}%")
                  ->orWhereHas('department', function ($d) use ($search) {
                      $d->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->where(
                'department_id',
                $validated['department_id']
            );
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where(
                'status',
                $validated['status']
            );
        }

        $rooms = $query
            ->orderBy('id', 'desc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Rooms retrieved successfully.',
            'rooms' => $rooms,
        ], 200);
    }

    // Create a new room
    public function store(Request $request)
    {
        $validated = $request->validate([
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')
                    ->where('is_active', true),
            ],

            'room_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rooms', 'room_number')
                    ->where(
                        'department_id',
                        $request->input('department_id')
                    ),
            ],

            'room_type' => 'nullable|string|max:50',
            'floor' => 'nullable|integer',
            'capacity' => 'required|integer|min:1',
            'status' => 'sometimes|in:available,maintenance',
        ]);

        $validated['status'] =
            $validated['status'] ?? 'available';

        $room = Room::create($validated);

        $room->load('department');

        return response()->json([
            'success' => true,
            'message' => 'Room created successfully.',
            'room' => $room,
        ], 201);
    }

    // Display a specific room
    public function show(Room $room)
    {
        $room->load('department');

        $room->loadCount([
            'admissions',
            'activeAdmissions'
        ]);

        return response()->json([
            'success' => true,
            'room' => $room,
            'available_beds' => max(
                0,
                $room->capacity - $room->active_admissions_count
            ),
        ], 200);
    }

    // Update room
    public function update(Request $request, Room $room)
    {
        return DB::transaction(function () use ($request, $room) {

            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($room->id);

            $departmentId = $request->input(
                'department_id',
                $room->department_id
            );

            $validated = $request->validate([
                'department_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    Rule::exists('departments', 'id')
                        ->where('is_active', true),
                ],

                'room_number' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:30',
                ],

                'room_type' => 'sometimes|nullable|string|max:50',
                'floor' => 'sometimes|nullable|integer',
                'capacity' => 'sometimes|required|integer|min:1',
                'status' => 'sometimes|required|in:available,occupied,maintenance',
            ]);

            $roomNumber = $validated['room_number']
                ?? $room->room_number;

            // Prevent duplicate room numbers in the same department
            $duplicateRoom = Room::where(
                'department_id',
                $departmentId
            )
                ->where('room_number', $roomNumber)
                ->where('id', '!=', $room->id)
                ->exists();

            if ($duplicateRoom) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room number already exists in this department.',
                ], 422);
            }

            $activeAdmissions = $room
                ->activeAdmissions()
                ->count();

            $capacity = $validated['capacity']
                ?? $room->capacity;

            // Prevent reducing capacity below current occupancy
            if ($capacity < $activeAdmissions) {
                return response()->json([
                    'success' => false,
                    'message' => 'Capacity cannot be less than current occupancy.',
                ], 409);
            }

            // Prevent changing department if room has admission history
            if (
                (int) $departmentId !== (int) $room->department_id
                && $room->admissions()->exists()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change department for a room with admission records.',
                ], 409);
            }

            $status = $validated['status']
                ?? $room->status;

            // Prevent maintenance while patients are admitted
            if ($status === 'maintenance' && $activeAdmissions > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot set an occupied room to maintenance.',
                ], 409);
            }

            // Keep room status consistent with its occupancy
            if ($status !== 'maintenance') {
                $status = $activeAdmissions >= $capacity
                    ? 'occupied'
                    : 'available';
            }

            $validated['status'] = $status;

            $room->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Room updated successfully.',
                'room' => $room->fresh()->load('department'),
            ], 200);
        });
    }

    // Delete room
    public function destroy(Room $room)
    {
        if ($room->admissions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a room with admission records.',
            ], 409);
        }

        try {
            $room->delete();

        } catch (QueryException $e) {

            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room has related records and cannot be deleted.',
                ], 409);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Room deleted successfully.',
        ], 200);
    }
}