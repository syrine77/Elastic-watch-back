<?php

namespace Modules\Notification\Http\Controllers;

use App\Events\LedControl;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\DataCollection\Entities\DataCollection;
use Modules\Notification\Entities\Notification;
use Illuminate\Support\Facades\Auth;
use Google\Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Modules\Notification\Http\Resources\NotificationResource;
use Modules\User\Entities\FcmToken;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        try {

            $unreadMessages = DataCollection::withoutGlobalScopes()->select('indice_id', 'position_id', 'valeur')->latest()
                ->groupBy('indice_id', 'position_id')
                ->get();

            return $unreadMessages;
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if ($request->input('sortBy')) {
                $sortBy = explode('-', $request->input('sortBy'))[0];
                $orderBy = explode('-', $request->input('sortBy'))[1];
            }
            $customers =  DataCollection::withoutGlobalScopes()->select('indice_id', 'position_id', 'valeur')
                //->with('indice')->with('position')
                // ->when(
                //     $request->has('filter') && $request->filter == 'is_new',
                //     function ($query) use ($request) {
                //         return $query->where('is_new', 1);
                //     }
                // )
                ->GroupBy('indice_id', 'position_id')
                ->orderBy(
                    $sortBy,
                    $orderBy
                )
                ->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $customers;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    //Send notification using firebase to mobile app
    public static function sendNotification($token, $title, $body, $deviceId, $notificationId)
    {
        $url = 'https://fcm.googleapis.com/v1/projects/elastic-watch-71b7d/messages:send';
        $headers = [
            'Authorization' => 'Bearer ' . self::getAccessToken(),
            'Content-Type' => 'application/json',
        ];

        $notification = [
            'title' => $title,
            'body' => $body,
        ];

        // Ensure $data is correctly defined
        $data = [
            'device_id' => (string) $deviceId,
            'notification_id' => (string) $notificationId,
        ];

        $message = [
            'message' => [
                'token' => $token,
                'notification' => $notification,
                'data' => $data,  // Ensure this variable exists
                'android' => [
                    'priority' => 'HIGH',
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'sound' => 'default',
                        ],
                    ],
                ],
            ],
        ];

        $response = Http::withHeaders($headers)->post($url, $message);
        Log::info('Firebase response: ' . $response->body());

        // Clean up invalid tokens
        $responseJson = $response->json();
        if (isset($responseJson['error']['details'][0]['errorCode']) && $responseJson['error']['details'][0]['errorCode'] === 'UNREGISTERED') {
            FcmToken::where('fcm_token', $token)->delete();
            Log::warning("Deleted unregistered FCM token: $token");
        }

        return $responseJson;
    }

    private static function getAccessToken()
    {
        $credentialsPath = base_path('firebase-adminsdk.json');

        $client = new Client();
        $client->setAuthConfig($credentialsPath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');

        $token = $client->fetchAccessTokenWithAssertion();
        return $token['access_token'];
    }

    public function getNotifications(Request $request)
    {
        try {
            $user = Auth::user();
            $isRead = $request->query('is_read');
            $perPage = $request->query('per_page', 5);

            // Base query with eager loading
            $query = Notification::where('user_id', $user->id)
                ->with([
                    'device' => function ($query) {
                        $query->select('id', 'designation');
                    },
                    'dataCollection' => function ($query) {
                        $query->select('id', 'image');
                    }
                ]);

            // Apply read filter if provided
            if (!is_null($isRead)) {
                $query->where('is_read', $isRead);
            }

            // Get paginated results
            $notifications = $query->orderByDesc('created_at')
                ->paginate($perPage);

            // Convert each item to array with Tunisia timezone
            $transformedData = $notifications->getCollection()->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'user_id' => $notification->user_id,
                    'device_id' => $notification->device_id,
                    'data_collection_id' => $notification->data_collection_id,
                    'system_error_id' => $notification->system_error_id,
                    'title' => $notification->title,
                    'body' => $notification->body,
                    'is_read' => $notification->is_read,
                    'created_at' => optional($notification->created_at)->timezone('Africa/Tunis')->toDateTimeString(),
                    'updated_at' => optional($notification->updated_at)->timezone('Africa/Tunis')->toDateTimeString(),
                    'device' => $notification->device ? [
                        'id' => $notification->device->id,
                        'designation' => $notification->device->designation,
                    ] : null,
                    'data_collection' => $notification->dataCollection ? [
                        'id' => $notification->dataCollection->id,
                        'image' => $notification->dataCollection->image,
                    ] : null,
                ];
            });

            // Replace collection in pagination object
            $notifications->setCollection(collect($transformedData));

            // Count unread
            $totalUnreadCount = Notification::where('user_id', $user->id)
                ->where('is_read', false)
                ->count();

            // Final response
            return response()->json([
                'totalUnreadCount' => $totalUnreadCount,
                'notifications' => $notifications,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Failed to load notifications.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    // API: Mark notification as read
    public function markAsRead($id)
    {
        try {
            $notification = Notification::findOrFail($id);
            $notification->is_read = true;
            $notification->save();

            return response()->json(['message' => 'Notification marked as read']);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
    // API: Mark all notifications as read
    public function markAllAsRead()
    {
        try {
            // Update all unread notifications for the authenticated user
            Notification::where('user_id', auth()->id())  // Use auth()->id() to get the authenticated user's ID
                ->where('is_read', false)                 // Only target unread notifications
                ->update(['is_read' => true]);             // Mark them as read

            return response()->json(['message' => 'All notifications marked as read']);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
}
