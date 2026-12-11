<?php

namespace App\Http\Controllers\Itinerary;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Lonceng notifikasi: daftar pengingat terbaru dan tandai sudah dibaca.
 */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = $user->notifications()
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (DatabaseNotification $n): array => [
                'id' => $n->id,
                'title' => (string) data_get($n->data, 'title', 'Pengingat'),
                'body' => (string) data_get($n->data, 'body', ''),
                'url' => (string) data_get($n->data, 'url', route('trips.index')),
                'read' => $n->read_at !== null,
                'time' => $n->created_at?->locale('id')->diffForHumans(),
            ]);

        return response()->json([
            'status' => 'success',
            'unread' => $user->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['status' => 'success', 'unread' => 0]);
    }
}
