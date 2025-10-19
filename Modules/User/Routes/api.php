<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\GoogleController;
use Modules\User\Http\Controllers\MicrosoftController;
use Modules\User\Http\Controllers\PermissionController;
use Modules\User\Http\Controllers\RoleController;
use Modules\User\Http\Controllers\UserController;
use Modules\User\Http\Controllers\AuditController;
use Modules\User\Http\Controllers\UserHasAccessToModelController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


Route::post('password/email', [UserController::class, 'sendResetCode']);
Route::post('password/verify-code', [UserController::class, 'verifyResetCode']);
Route::post('password/reset', [UserController::class, 'resetPassword']);
Route::post('password/init', [UserController::class, 'initPassword'])->name('password.init');


Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post("login", "UserController@userLogin");
Route::post("signup", "UserController@userSignUp");

Route::get("user/{email}", "UserController@userDetail");

Route::post('/login/google', [GoogleController::class, 'loginWithGoogle']);
Route::post('/login/microsoft', [MicrosoftController::class, 'loginWithMicrosoft']);

//this is used for verifying token in the mobile app
Route::middleware('auth:api')->get('/me', function (Request $request) {
    return response()->json([
        'success' => true,
        'user' => $request->user(),
        'permissions' => $request->user()->getAllPermissions()->pluck("name"),
    ]);
});

Route::group(
    [
        'prefix' => 'users',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::get('/all', 'UserController@all');
        Route::delete('/delete-account', 'UserController@deleteAccount');
        Route::apiResource('/', 'UserController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
        Route::patch('/{id}/updateProfile', 'UserController@updateProfile');
        Route::patch('/{id}/changePassword', 'UserController@updatePassword');
    }
);

Route::group(
    [
        'prefix' => 'roles',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        //Route::get('/all', 'RoleController@all');
        Route::apiResource('/', 'RoleController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
        Route::post('/assignRoles', [RoleController::class, 'assignRoles']);
        Route::post('/assignPermissionsToRole', [RoleController::class, 'assignPermissionsToRole']);
        Route::get('/all', [RoleController::class, 'all']);
    }
);

Route::group(
    [
        'prefix' => 'permissions',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        //Route::get('/all', 'PermissionController@all');
        Route::apiResource('/', 'PermissionController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);
Route::group([
    'prefix' => 'acls',
    'middleware' => 'auth:api',
], function () {
    // ✅ Get all ACLs grouped by user
    Route::get('/', [UserHasAccessToModelController::class, 'index']);

    // ✅ Get ACLs for a specific user (grouped by model)
    Route::get('/user/{id}', [UserHasAccessToModelController::class, 'getUserAcls'])
        ->where('id', '[0-9]+');

    // ✅ Get list of all available ACL model types with data (for UI checkboxes/tree)
    Route::get('/models', [UserHasAccessToModelController::class, 'getAclModelsWithData']);

    // ✅ Assign ACLs to a user (create only)
    Route::post('/', [UserHasAccessToModelController::class, 'assignAcls']);

    // ✅ Sync/update ACLs for a user (including optional removal)
    Route::put('/', [UserHasAccessToModelController::class, 'update']);

    // ✅ Get all users that doesn't have assigned ACLs
    Route::get('/getNotAssignedUsers', [UserHasAccessToModelController::class, 'getNotAssignedUsers']);

    // ✅ Remove all ACLs for a user
    Route::delete('/user/{id}', [UserHasAccessToModelController::class, 'destroy'])
        ->where('id', '[0-9]+');
});

Route::group(
    [
        'prefix' => 'audits',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::get('/grouped', [AuditController::class, 'grouped']);
        Route::get('/', [AuditController::class, 'index']);
    }
);
