<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class MyNotificationController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['success' => true, 'notifications' => Notification::query()
            ->where('user_id', $request->user()->id)
            ->select('id', 'title', 'message', 'type', 'priority', 'read_at', 'created_at')
            ->latest('id')->paginate(15)]);
    }

    public function read(Request $request, Notification $notification)
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);
        $notification->markAsRead();
        return response()->json(['success' => true]);
    }
}
