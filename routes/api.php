<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\UserController;
use League\OAuth2\Server\CryptKey;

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

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::post('/iot_data', 'App\Http\Controllers\ToolController@esp32');

Route::group(['prefix' => 'users', /*'middleware' => 'CORS'*/], function ($router) {
    Route::post('/register', [UserController::class, 'register'])->name('register.user');
    Route::post('/login', [UserController::class, 'login'])->name('login.user');
    Route::post('/pointageLogin', [UserController::class, 'pointageLogin']);
    Route::get('/view-profile', [UserController::class, 'viewProfile'])->name('profile.user');
    Route::post('/logout', [UserController::class, 'logout'])->name('logout.user');
});

//Route::group(['prefix' => 'unauthorized', 'middleware' => 'CORS'],function () {
//Route::get('/unauthorized', [UserController::class, 'unauthorized'])->name('unauthorized');
//});

Route::get('/unauthorized', function () {
    return view('welcome');
})->name('unauthorized');
Route::get('/test', function () {
    $publicKey = File::get(storage_path('oauth-public.key'));
     $privateKey = File::get(storage_path('oauth-private.key')); // Uncomment si tu en as vraiment besoin

    return Response::json([
        'public_key' => $publicKey,
        'private_key' => $privateKey,
    ]);
});
Route::get('/debug-key', function () {
    $path = storage_path('oauth-private.key');

    try {
        $cryptKey = new CryptKey($path, null, false);

        return response()->json([
            'key_path' => $path,
            'exists' => file_exists($path),
            'readable' => is_readable($path),
            'excerpt' => substr(file_get_contents($path), 0, 100),
            'crypt_key_valid' => !empty($cryptKey->getKeyContents()),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
    }
});
