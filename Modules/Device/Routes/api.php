<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Device\Http\Controllers\DeviceAccessController;
use Modules\Device\Http\Controllers\DeviceController;
use Modules\Pointage\Entities\Pointage;
use Modules\Pointage\Http\Controllers\PointageController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|


Route::middleware('auth:api')->get('/device', function (Request $request) {
    return $request->user();
});
*/
// Route Authenticate Device
Route::post('/devices/authenticate', 'DeviceController@authenticateDevice');
Route::post('/devices/keepinlive/store', 'DeviceController@storeKeepInLive');
Route::post('/devices/gateway/store', 'DeviceController@addDeviceFromGateway');

Route::group(
    [
        'prefix' => 'devices',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        //Route::post('', 'TaskController@store')->middleware('enforcer:task,create');
        Route::get('/all', 'DeviceController@all');
        Route::get('/paginated', 'DeviceController@getAllDevicesPaginated');
        Route::get('/gateway/all', 'DeviceController@getGateways');
        Route::get('/by_type', 'DeviceController@getDevicesByType');
        Route::patch('/switchStatus', 'DeviceController@switchStatus');
        Route::put('/keep_in_live/{device_id}', 'DeviceController@checkDeviceInLive');
        Route::put('/', 'DeviceController@edit');
        Route::apiResource('/', 'DeviceController')->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
        Route::get('/device-access', [DeviceAccessController::class, 'index']);
        Route::post('/device-access', [DeviceAccessController::class, 'store']);
        Route::get('/device-access/by-device/{deviceId}', [DeviceAccessController::class, 'showByDeviceId']);
        Route::get('/device-access/by-user/{userId}', [DeviceAccessController::class, 'showByUserId']);
        Route::get('/device-access/by-subDevice/{subDeviceId}', [DeviceAccessController::class, 'showBySubDeviceId']);

        Route::get('/getUserID', [DeviceAccessController::class, 'getCurrentUserId']);

        Route::get('/by-id/{deviceId}', [DeviceController::class, 'getDeviceByID']);
        Route::get('/{deviceId}/subdevices', [DeviceController::class, 'getSubDevices']);

        Route::get('/items', [DeviceController::class, 'items']);
        Route::get('/getDeviceLatestData/{id}', [DeviceController::class, 'getDeviceLatestData']);
        Route::get('/getDeviceLatestDatas/{id}', [DeviceController::class, 'getDeviceLatestDatas']);
    }
);


Route::group(
    [
        'prefix' => 'device_etats',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {

        Route::get('/all', 'DeviceEtatController@all');
        Route::apiResource('/', 'DeviceEtatController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);
