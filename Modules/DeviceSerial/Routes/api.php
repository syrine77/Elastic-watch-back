<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|


Route::middleware('auth:api')->get('/deviceserial', function (Request $request) {
    return $request->user();
});
*/

Route::group(
    [
        'prefix' => 'DeviceSerial',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::get('/all', 'DeviceSerialController@all');
        Route::apiResource('/', 'DeviceSerialController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);
