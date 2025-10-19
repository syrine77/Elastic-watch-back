<?php

use Illuminate\Http\Request;
use Modules\Zones\Http\Controllers\ZonesController;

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

Route::group([
    'middleware' => 'api',
    'prefix' => 'zones',
], function () {
    Route::get('/{sub_device_id}', [ZonesController::class, 'getZonesGateway']);
    Route::post('/', [ZonesController::class, 'storeZoneGateway']);
});