<?php

namespace App\Http\Controllers\Itinerary;

use App\Http\Controllers\Controller;
use App\Http\Requests\Itinerary\PushSubscriptionRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Mendaftarkan / mencabut langganan Web Push perangkat ini.
 */
class PushSubscriptionController extends Controller
{
    public function store(PushSubscriptionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->updatePushSubscription(
            (string) $request->validated('endpoint'),
            $request->validated('keys.p256dh'),
            $request->validated('keys.auth'),
            $request->validated('content_encoding') ?? 'aes128gcm',
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi pengingat aktif di perangkat ini. 🔔',
        ], 201);
    }

    public function destroy(PushSubscriptionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->deletePushSubscription((string) $request->validated('endpoint'));

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi pengingat dimatikan di perangkat ini.',
        ]);
    }
}
