<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index()
    {
        $notifications = Notifikasi::where('user_id', auth()->id())
            ->latest()
            ->take(30)
            ->get();

        return response()->json([
            'notifications' => $notifications,
            'unread_count'  => $notifications->where('dibaca', false)->count(),
        ]);
    }

    public function markAsRead($id)
    {
        $notif = Notifikasi::where('user_id', auth()->id())->findOrFail($id);
        $notif->update(['dibaca' => true]);

        if (request()->header('X-Inertia')) {
            return back();
        }

        return response()->json(['success' => true]);
    }

    public function markAllAsRead()
    {
        Notifikasi::where('user_id', auth()->id())
            ->where('dibaca', false)
            ->update(['dibaca' => true]);

        if (request()->header('X-Inertia')) {
            return back();
        }

        return response()->json(['success' => true]);
    }
}
