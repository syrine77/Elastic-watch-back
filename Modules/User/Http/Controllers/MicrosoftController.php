<?php

namespace Modules\User\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Modules\User\Entities\User;
use Illuminate\Support\Facades\Log;


class MicrosoftController extends Controller
{
    public function loginWithMicrosoft(Request $request)
    {
        try {
            $accessToken = $request->input('access_token');
            $fcmToken = $request->input('fcm_token');

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Accept' => 'application/json',
            ])->get('https://graph.microsoft.com/v1.0/me');

            // Check if the request was successful
            if ($response->successful()) {

                $email = $response['mail'];
                $user = User::where('email', $email)->first();

                if ($user) {
                    if ($fcmToken != null) {
                        if ($user->fcm_token != null) {
                            $existingFcmToken = $user->fcm_token;
                            if ($existingFcmToken != $fcmToken) {
                                $user->update(['fcm_token' => $fcmToken]);
                            }
                        }
                        $user->update(['fcm_token' => $fcmToken]);
                    }
                    $success['user'] =  $user;
                    $success['token'] =  $user->createToken('mobile_app')->accessToken;

                    return $this->sendResponse($success, 'User login successfully.');
                } else {
                    return response()->json([
                        'message' => 'User with email ' . $email . ' not found',
                    ], 403);
                }
            } else {
                // Log and handle the error
                Log::error('Failed to fetch user data from Microsoft Graph API: ' . $response->status());
                throw new \Exception('Failed to fetch user data from Microsoft Graph API');
            }
        } catch (\Throwable $th) {
            Log::error('Failed to fetch user data' . $th);
            throw $th;
        }
    }
}
