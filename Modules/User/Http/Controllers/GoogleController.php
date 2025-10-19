<?php

namespace Modules\User\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\User\Entities\User;
use Illuminate\Support\Facades\Http;
use Modules\User\Entities\FcmToken;

class GoogleController extends Controller
{
    public function loginWithGoogle(Request $request)
    {
        $googleToken = $request->input('id_token');

        if (!$googleToken) {
            Log::error("❌ Google ID Token is missing!");
            return response()->json(['error' => 'Google ID Token is required'], 400);
        }

        try {
            $googleResponse = Http::get("https://www.googleapis.com/oauth2/v3/tokeninfo?id_token={$googleToken}");
            $googleData = $googleResponse->json();

            if (!$googleResponse->successful() || !isset($googleData['email'])) {
                Log::error("❌ Invalid Google Token. Response: ", $googleData);
                return response()->json(['error' => 'Invalid Google token'], 400);
            }

            // Check if user exists in the database
            $user = User::where('email', $googleData['email'])->first();

            if (!$user) {
                Log::error("❌ User not found in the database: " . $googleData['email']);
                return response()->json(['error' => 'User not found'], 401);
            }

            $fcmToken = $request->input('fcm_token');
            // Update FCM token if needed
            if ($fcmToken) {
                // Remove this token if it exists for another user
                FcmToken::where('fcm_token', $fcmToken)
                    ->where('user_id', '!=', $user->id)
                    ->delete();

                // Create or update the token for this user
                FcmToken::updateOrCreate(
                    ['fcm_token' => $fcmToken],
                    ['user_id' => $user->id]
                );
            }

            // Generate authentication token
            $token = $user->createToken('authToken')->accessToken;

            return response()->json([
                'success' => true,
                'token' => $token,
                'user' => $user,
                'permissions' => $user->getAllPermissions()->pluck("name"),
            ]);
        } catch (\Exception $e) {
            Log::error("❌ Authentication failed: " . $e->getMessage());
            return response()->json(['error' => 'Authentication failed', 'message' => $e->getMessage()], 500);
        }
    }
}
