<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

class PushController extends Controller
{
    /**
     * Store a new push subscription.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            if (!Auth::check()) {
                return response()->json(['message' => 'User not authenticated'], 401);
            }

            $user = Auth::user();
            $data = $request->json()->all();

            $endpoint = $data['endpoint'];
            $publicKey = $data['keys']['p256dh'] ?? null;
            $authToken = $data['keys']['auth'] ?? null;

            $user->pushSubscriptions()->updateOrCreate(
                ['endpoint' => $endpoint],
                [
                    'public_key' => $publicKey,
                    'auth_token' => $authToken,
                ]
            );

            return response()->json(['message' => 'Subscription saved successfully'], 200);

        } catch (\Exception $e) {
            // Log the detailed error for debugging
            \Log::error('Push subscription failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to save subscription', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Send a test push notification.
     */
    public function send(): JsonResponse
    {
        try {
            if (!Auth::check()) {
                return response()->json(['message' => 'User not authenticated'], 401);
            }
            
            $user = Auth::user();
            $subscriptions = $user->pushSubscriptions()->get();

            if ($subscriptions->isEmpty()) {
                return response()->json(['message' => 'No active subscriptions found for this user'], 404);
            }

            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => env('VAPID_SUBJECT'),
                    'publicKey' => env('VAPID_PUBLIC_KEY'),
                    'privateKey' => env('VAPID_PRIVATE_KEY'),
                ],
            ]);

            foreach ($subscriptions as $subscription) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $subscription->endpoint,
                        'publicKey' => $subscription->public_key,
                        'authToken' => $subscription->auth_token,
                    ]),
                    json_encode(['title' => 'Laravel Push', 'body' => 'This is a test notification from your Laravel app!']),
                );
            }

            foreach ($webPush->flush() as $report) {
                $endpoint = $report->getRequest()->getUri()->__toString();

                if ($report->isSuccess()) {
                    \Log::info("Notification sent successfully to {$endpoint}.");
                } else {
                    \Log::error("Notification failed to send to {$endpoint}: {$report->getReason()}.");
                    // Optionally, delete the failed subscription from the database
                    // $subscription = $subscriptions->firstWhere('endpoint', $endpoint);
                    // if ($subscription) {
                    //     $subscription->delete();
                    // }
                }
            }

            return response()->json(['message' => 'Notification sent successfully'], 200);

        } catch (\Exception $e) {
            \Log::error('Push notification failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to send notification', 'error' => $e->getMessage()], 500);
        }
    }
}
