<?php

use Illuminate\Support\Facades\Route;
use Modules\SubDevice\Http\Controllers\SubDeviceController;
use Modules\Device\Http\Controllers\DeviceController;

Route::group(
    [
        'prefix' => 'subdevices',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::get('/', [SubDeviceController::class, 'index']);
        Route::post('/', [SubDeviceController::class, 'store']);
        Route::get('/{subdevice_id}', [SubDeviceController::class, 'showById']);
        Route::put('/attach_sub_device_to_position/{subdevice_id}/{position_id}', [SubDeviceController::class, 'attachSubdeviceToPosition']);
        Route::put('/detach_sub_device_from_position/{subdevice_id}', [SubDeviceController::class, 'detachSubdeviceFromPosition']);
        Route::get('/unattached/{device_id}', [SubDeviceController::class, 'getUnattachedSubDevices']);
    }
);

Route::group(
    ['prefix' => 'subdevices', 'where' => ['id' => '[0-9]+']],
    function () {
        Route::post('/authenticate',  [DeviceController::class, 'authenticateDevice']);
        Route::get('/sub_devices/{subdevice_id}/{token}', [SubDeviceController::class, 'getSubDeviceGateway']);
        Route::get('/details/{device_id}', [DeviceController::class, 'showDetails']);
        Route::post('/add_sub_device', [SubDeviceController::class, 'storeSubDeviceGateway']);
        Route::put('/attach_sub_device_to_position/{idDev}/{position_id}', [SubDeviceController::class, 'attachSubdeviceToPosition']);
    }
);
