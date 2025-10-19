<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller as ControllersController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Modules\User\Entities\FcmToken;
use Modules\User\Entities\User;
use  App\Notifications\InitPasswordNotification;
use App\Services\TenantService;

class UserController extends ControllersController
{
    protected $user;
    public function __construct()
    {
        //$this->middleware("auth:api", ["except" => ["login", "register", "sendResetCode", "verifyResetCode", "resetPassword"]]);
        $this->user = new User;
    }
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'email' => 'required|string|unique:users',
            'password' => 'required|min:6|confirmed',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->messages()->toArray()
            ], 500);
        }
        $data = [
            "name" => $request->name,
            "email" => $request->email,
            "password" => Hash::make($request->password)
        ];
        $this->user->create($data);
        $responseMessage = "Registration Successful";
        return response()->json([
            'success' => true,
            'message' => $responseMessage
        ], 200);
    }
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string',
            'password' => 'required',
            'fcm_token' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                "message" => "Invalid email or password"
            ], 422);
        }

        $credentials = $request->only(["email", "password"]);
        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !auth()->attempt($credentials)) {
            return response()->json([
                "success" => false,
                "message" => "Invalid email or password"
            ], 422);
        }

        /** @var \Modules\User\Entities\User $user **/
        $user = auth()->user();
        $accessToken = $user->createToken('authToken')->accessToken;

        $fcmToken = $request->input('fcm_token');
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

        return $this->respondWithToken($accessToken, "Login Successful", [
            'user' => $user,
            'permissions' => $user->getAllPermissions()->pluck("name"),
        ]);
    }
    public function logout(Request $request)
    {
        /** @var \Modules\User\Entities\User $user **/
        $user = Auth::guard("api")->user();
        $fcmToken = $request->input('fcm_token');

        if ($fcmToken) {
            // Only remove the token if it belongs to this user
            FcmToken::where('fcm_token', $fcmToken)
                ->where('user_id', $user->id)
                ->delete();
        }

        $user->token()->revoke();

        return response()->json([
            'success' => true,
            'message' => "Successfully logged out"
        ], 200);
    }
    public function viewProfile()
    {
        $responseMessage = "user profile";
        $data = Auth::guard("api")->user();
        return response()->json([
            "success" => true,
            "message" => $responseMessage,
            "data" => $data
        ], 200);
    }
    public function unauthorized()
    {
        return response()->json([
            'success' => false,
            'message' => 'unauthorized'
        ], 401);
    }

    public function pointageLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password format'
            ], 422);
        }

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            /** @var \Modules\User\Entities\User $user */
            $user = Auth::user();
            
            // ✅ Génération correcte du token Passport
            $tokenResult = $user->createToken('PointageApp');
            $accessToken = $tokenResult->accessToken;

            // ✅ Retourner juste le token comme dans votre version originale
            return $accessToken;
            
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorised',
                'error' => 'Invalid credentials'
            ], 401);
        }
    }

    public function all(Request $request){
        $users = User::all();
      
        return response()->json([
            "success" => true,
            "data" => $users
        ], 200);
    }

    public function index(Request $request)
    {
        $query = User::with('roles')->orderBy('created_at', 'desc');
        // Name filter
        if ($request->has('name') && $request->name != '') {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        // Email filter
        if ($request->has('email') && $request->email != '') {
            $query->where('email', 'like', '%' . $request->email . '%');
        }
        // Role filter (assuming the roles are passed as an array of role ids)
        if ($request->has('roles') && !empty($request->roles)) {
            $query->whereHas('roles', function ($roleQuery) use ($request) {
                $roleQuery->whereIn('id', $request->roles);
            });
        }
        // Execute the query
        $users = $query->get();
        foreach ($users as $key => $user) {
            // Get the user's permissions and add them to the user array
            $user['all_permissions'] = $user->getAllPermissions();
        }
        return $users;
    }
    public function show(Request $request)
    {
        return User::where('id', $request->id)->with('roles')->with('permissions')->first();
    }
    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                "name" => "required",
                "email" => "required|email",
                'roles' => 'array'
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                "status" => 422, // Unprocessable Entity
                "success" => false,
                "validation_error" => $validator->errors()
            ], 422);
        }
        try {
            $user = User::where("email", $request->email)->whereNull('deleted_at')->first();
            if (!$user) {
                $userDataArray = [
                    "name" => $request->name,
                    "email" => $request->email,
                    "password" => Hash::make(Str::random(7)),
                ];
                $newUser = User::create($userDataArray);
                $newUser->syncRoles([$request->roles]);

                if ($newUser) {
                    $tenant = TenantService::getTenant()->name;

                    // Generate token
                    $token = Hash::make(Str::random(64));

                    // Store hashed token
                    DB::table('password_resets')->updateOrInsert(
                        ['email' => $newUser->email],
                        [
                            'token' => $token,
                            'created_at' => Carbon::now(),
                        ]
                    );

                    // add try catch to know if the email sent successfully !!
                    $frontendUrl = "https://{$tenant}.myapp.ew.tn/init-password?" . http_build_query(
                        [
                            'email' => $newUser->email,
                            'token' => $token,
                        ]
                    );

                    // Build frontend URL
                    //Local test
                    // $frontendUrl = "http://localhost:3000/init-password?" . http_build_query([
                    //     'email' => $newUser->email,
                    //     'token' => $token,
                    // ]);

                    // Send notification with the **frontend** URL

                    // Send email with the code (not a link)
                    Mail::send('emails.password_init', ['name' => $newUser->name, 'link' => $frontendUrl], function ($message) use ($newUser) {
                        $message->to($newUser->email);
                        $message->subject('Your Password Reset Code');
                        $logoPath = public_path('images/logo.png');
                        $cid = $message->embed($logoPath);
                        view()->share('logo', $cid);
                    });

                    return response()->json([
                        "status" => 200,
                        "success" => true,
                        "message" => "User added successfully and email sent to " . $newUser->email,
                        "data" => $newUser
                    ]);
                } else {
                    return response()->json([
                        "status" => 500,
                        "success" => false,
                        "message" => "Failed to add user"
                    ], 500);
                }
            } else {
                return response()->json([
                    "status" => 409, // Conflict
                    "success" => false,
                    "message" => "User already exists in database"
                ], 409);
            }
        } catch (\Throwable $th) {
            return response()->json([
                "status" => 500,
                "success" => false,
                "error" => $th->getMessage()
            ], 500);
        }
    }
    public function update(Request $request, $id)
    {
        Log::debug($request->all());
        try {
            $request->validate([
                'id' => 'required',
                'name' => 'required|string',
                'email' => 'required|email',
                'roles' => 'array'
            ]);
            $user = User::findOrFail($request->id);

            $user->update([
                'name' => $request->name,
                'email' => $request->email,
            ]);
            $user->syncRoles([$request->roles]);
            return response('success', 201);
        } catch (\Throwable $th) {
            return response('error:' . $th->getMessage(), 404);
        }
    }

    public function updateProfile(Request $request, $id)
    {
        Log::debug($request->all());
        try {
            $request->validate([
                'name' => 'required|string',
            ]);
            $user = User::findOrFail($id);

            $user->update([
                'name' => $request->name,
            ]);
            return response('success', 200);
        } catch (\Throwable $th) {
            return response('error:' . $th->getMessage(), 404);
        }
    }

    public function updatePassword(Request $request, $id)
    {
        try {
            $request->validate([
                'current_password' => 'required|string',
                'new_password' => 'required|min:6|confirmed',
            ]);

            $user = User::findOrFail($id);

            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect.',
                ], 400);
            }

            $user->update([
                'password' => Hash::make($request->new_password),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password updated successfully !',
            ], 200);
        } catch (\Throwable $th) {
            return response('error:' . $th->getMessage(), 500);
        }
    }
    public function destroy($id)
    {
        User::find($id)->delete();
        return response('deleted', 200);
    }
    public function userSignUp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "name" => "required",
            "email" => "required|email",
            "password" => "required",
        ]);
        if ($validator->fails()) {
            return response()->json(["status" => "failed", "message" => "validation_error", "errors" => $validator->errors()]);
        }
        $userDataArray = array(
            "name" => $request->name,
            "email" => $request->email,
            "password" => md5($request->password),
        );
        $user_status = User::where("email", $request->email)->first();
        if (!is_null($user_status)) {
            return response()->json(["status" => "failed", "success" => false, "message" => "Whoops! email already registered"]);
        }
        $user = User::create($userDataArray);
        if (!is_null($user)) {
            return response()->json(["status" => 200, "success" => true, "message" => "Registration completed successfully", "data" => $user]);
        } else {
            return response()->json(["status" => "failed", "success" => false, "message" => "failed to register"]);
        }
    }
    public function userLogin(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                "email" => "required|email",
                "password" => "required"
            ]
        );
        if ($validator->fails()) {
            return response()->json(["status" => "failed", "validation_error" => $validator->errors()]);
        }
        // check if entered email exists in db
        $email_status = User::where("email", $request->email)->first();
        // if email exists then we will check password for the same email
        if (!is_null($email_status)) {
            $password_status = User::where("email", $request->email)->where("password", md5($request->password))->first();
            // if password is correct
            if (!is_null($password_status)) {
                $user = $this->userDetail($request->email);
                return response()->json(["status" => 200, "success" => true, "message" => "You have logged in successfully", "data" => $user]);
            } else {
                return response()->json(["status" => "failed", "success" => false, "message" => "Unable to login. Incorrect password."]);
            }
        } else {
            return response()->json(["status" => "failed", "success" => false, "message" => "Unable to login. Email doesn't exist."]);
        }
    }
    public function userDetail($email)
    {
        $user = array();
        if ($email != "") {
            $user = User::where("email", $email)->first();
            return $user;
        }
    }
    public function deleteAccount(Request $request)
    {
        $user = $request->user(); // Authenticated user

        // Optional: Confirm password before deletion
        if (!Hash::check($request->input('password'), $user->password)) {
            return response()->json(['message' => 'Password is incorrect'], 403);
        }

        $user->delete(); // Soft delete or permanent based on model setup

        return response()->json(['message' => 'Account deleted successfully'], 200);
    }
    public function initPassword(Request $request)
    {
        // log all request:
        Log::info('request: ' . json_encode($request->all()));

        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|confirmed|min:6',
        ]);

        $record = DB::table('password_resets')->where('email', $request->email)->first();
        //Log Record:
        Log::info("record: " . json_encode($record));

        if (!$record) {
            return response()->json(['message' => 'No reset request found.'], 404);
        }

        // Optional: check token expiry
        if (Carbon::parse($record->created_at)->addMinutes(30)->isPast()) {
            return response()->json(['message' => 'Token expired.'], 410);
        }

        // Check token
        if (!hash_equals($request->token, $record->token)) {
            return response()->json(['message' => 'Invalid token.'], 422);
        }

        // Reset the user's password
        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        // Clean up
        //DB::table('password_resets')->where('email', $request->email)->delete();

        return response()->json(['message' => 'Password has been reset successfully.']);
    }
    // Send code to email if email exists
    public function sendResetCode(Request $request)
    {
        try {
            //code...
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email address',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Generate a 6-digit code
            $email = $request->input('email');
            $code = strtoupper(Str::random(6));

            // Store hashed code in password_resets table
            DB::table('password_resets')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => Hash::make($code),
                    'created_at' => Carbon::now()
                ]
            );
            Log::info('Email received in request:', ['email' => $email]);
            Log::info('Email received in request:', ['email' => env('MAIL_FROM_ADDRESS')]);
            // Send email with the code (not a link)
            // Mail::mailer('smtp')->raw("Test SMTP depuis Laravel", function ($message) use ($email) {
            //     $message->to($email);
            //     $message->subject('Test Laravel Mail');
            // });
            Mail::mailer('smtp')->send('emails.password_reset', ['code' => $code], function ($message) use ($email) {
                $message->to($email);
                $message->subject('Your Password Reset Code');
                $logoPath = public_path('images/logo.png');
                $cid = $message->embed($logoPath);
                view()->share('logo', $cid);
            });


            Log::info("Mail envoyé avec succès depuis Laravel.");

            // Mail::send('emails.password_reset', ['code' => $code], function ($message) use ($email) {
            //     $message->to($email);
            //     $message->subject('Your Password Reset Code');
            // });

            return response()->json([
                'success' => true,
                'message' => 'A reset code has been sent to your email.'
            ], 200);
        } catch (\Throwable $th) {
            //throw $th;
            return response('error:' . $th->getMessage(), 500);
        }
    }
    // Verify code matches and is not expired
    public function verifyResetCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ]);

        $record = DB::table('password_resets')->where('email', $request->email)->first();

        if (!$record) {
            return response()->json(['message' => 'No reset request found for this email.'], 404);
        }

        // Check expiry - 90 seconds (1m30s)
        if (Carbon::parse($record->created_at)->addMinutes(30)->isPast()) {
            return response()->json(['message' => 'Verification code expired. Please request a new one.'], 410);
        }

        // Check code (hashed)
        if (!Hash::check($request->code, $record->token)) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }


        // Update token for reset password usage (optional)
        DB::table('password_resets')->where('email', $request->email)->update([
            'token' => $record->token,
            'created_at' => Carbon::now(),
        ]);

        return response()->json(['message' => 'Code verified.', 'token' => $record->token]);
    }
    // Reset password with email + token + password
    public function resetPassword(Request $request)
    {
        Log::info('request: ' . json_encode($request->all()));

        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $record = DB::table('password_resets')->where('email', $request->email)->first();

        if (!$record) {
            return response()->json(['message' => 'No reset request found.'], 404);
        }
        // Token check
        if (hash_equals($request->token, $record->token)) {
            // Update user password
            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return response()->json(['message' => 'User not found.'], 404);
            }

            $user->password = Hash::make($request->password);
            $user->save();

            // Delete reset record
            DB::table('password_resets')->where('email', $request->email)->delete();

            return response()->json(['message' => 'Password reset successful.']);
        } else {
            return response()->json(['message' => 'Invalid or expired token.'], 422);
        }
    }
}
