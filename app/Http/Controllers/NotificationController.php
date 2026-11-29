<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    // Display administrative notifications
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'user_id' => 'nullable|integer|exists:users,id',
            'type' => 'nullable|in:task,appointment,instruction,alert,reminder,general',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'is_read' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Notification::query()
            ->where(function ($q) use ($request) {

                // Admin can read their own notifications
                $q->where('user_id', $request->user()->id)

                    // Or administrative announcements
                    ->orWhere(function ($q) {
                        $this->administrativeOnly($q);
                    });
            })
            ->with($this->relationships());

        // Search
        if ($request->filled('search')) {

            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        // Filters
        foreach ([
            'user_id',
            'type',
            'priority'
        ] as $field) {

            if ($request->filled($field)) {
                $query->where($field, $validated[$field]);
            }
        }

        // Read / Unread filter
        if ($request->filled('is_read')) {

            if ($request->boolean('is_read')) {
                $query->whereNotNull('read_at');
            } else {
                $query->whereNull('read_at');
            }
        }

        $notifications = $query
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Notifications retrieved successfully.',
            'notifications' => $notifications,
        ], 200);
    }

    // Create an administrative notification
    public function store(Request $request)
    {
        $validated = $request->validate([

            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],

            'title' => 'required|string|max:200',

            'message' => 'required|string|max:5000',

            'type' => 'sometimes|in:general,reminder',

            'priority' => 'sometimes|in:low,medium,high',
        ]);

        return DB::transaction(function () use ($validated) {

            // Verify recipient
            $user = User::query()
                ->where('status', 'active')
                ->lockForUpdate()
                ->findOrFail($validated['user_id']);

            $notification = Notification::create([
                'user_id' => $user->id,
                'title' => $validated['title'],
                'message' => $validated['message'],
                'type' => $validated['type'] ?? 'general',
                'priority' => $validated['priority'] ?? 'medium',
                'read_at' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Notification created successfully.',
                'notification' => $notification->load(
                    $this->relationships()
                ),
            ], 201);
        });
    }

    // Display a specific notification
    public function show(
        Request $request,
        Notification $notification
    ) {
        $this->ensureCanView($request, $notification);

        return response()->json([
            'success' => true,
            'notification' => $notification->load(
                $this->relationships()
            ),
        ], 200);
    }

    // Update an unread administrative notification
    public function update(
        Request $request,
        Notification $notification
    ) {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:200',
            'message' => 'sometimes|required|string|max:5000',
            'type' => 'sometimes|required|in:general,reminder',
            'priority' => 'sometimes|required|in:low,medium,high',
        ]);

        return DB::transaction(function () use (
            $notification,
            $validated
        ) {

            $notification = Notification::query()
                ->lockForUpdate()
                ->findOrFail($notification->id);

            $this->ensureAdministrative($notification);

            if ($notification->isRead()) {

                return response()->json([
                    'success' => false,
                    'message' => 'Read notifications cannot be edited.',
                ], 409);
            }

            $notification->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Notification updated successfully.',
                'notification' => $notification->fresh()
                    ->load($this->relationships()),
            ], 200);
        });
    }

    // Delete an unread administrative notification
    public function destroy(Notification $notification)
    {
        return DB::transaction(function () use ($notification) {

            $notification = Notification::query()
                ->lockForUpdate()
                ->findOrFail($notification->id);

            $this->ensureAdministrative($notification);

            if ($notification->isRead()) {

                return response()->json([
                    'success' => false,
                    'message' => 'Read notifications cannot be deleted.',
                ], 409);
            }

            $notification->delete();

            return response()->json([
                'success' => true,
                'message' => 'Notification deleted successfully.',
            ], 200);
        });
    }

    // Mark personal notification as read
    public function markAsRead(
        Request $request,
        Notification $notification
    ) {
        if (
            (int) $notification->user_id
            !== (int) $request->user()->id
        ) {

            return response()->json([
                'success' => false,
                'message' => 'You can only mark your own notifications as read.',
            ], 403);
        }

        Notification::query()
            ->whereKey($notification->id)
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
            'notification' => $notification->fresh(),
        ], 200);
    }

    // Mark all personal notifications as read
    public function markAllAsRead(Request $request)
    {
        $updated = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All your notifications marked as read.',
            'updated_count' => $updated,
        ], 200);
    }

    // Count personal unread notifications
    public function unreadCount(Request $request)
    {
        $count = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $count,
        ], 200);
    }

    // Filter administrative notifications
    private function administrativeOnly($query)
    {
        return $query
            ->whereIn('type', [
                'general',
                'reminder',
            ])
            ->where('priority', '!=', 'urgent')
            ->whereNull('care_task_id')
            ->whereNull('appointment_id')
            ->whereNull('clinical_instruction_id')
            ->whereNull('home_care_task_id')
            ->whereNull('vital_sign_id')
            ->whereNull('ai_analysis_id')
            ->whereNull('discharge_plan_id');
    }

    // Check whether notification is administrative
    private function isAdministrative(
        Notification $notification
    ): bool {

        return $this->administrativeOnly(
            Notification::query()
                ->whereKey($notification->id)
        )->exists();
    }

    // Prevent modifying clinical notifications
    private function ensureAdministrative(
        Notification $notification
    ): void {

        abort_unless(
            $this->isAdministrative($notification),
            403,
            'Clinical or system notifications cannot be modified.'
        );
    }

    // Check viewing permission
    private function ensureCanView(
        Request $request,
        Notification $notification
    ): void {

        abort_unless(
            (int) $notification->user_id
                === (int) $request->user()->id

            || $this->isAdministrative($notification),

            403,
            'You are not authorized to view this notification.'
        );
    }

    // Load recipient information
    private function relationships(): array
    {
        return [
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
}