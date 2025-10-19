<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\DataCollection\Http\Controllers\DataCollectionController;
use Modules\Device\Entities\Device;
use Modules\DeviceSerial\Entities\DeviceSerial;
use Modules\Subscription\Http\Controllers\AccessController;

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
/*
Route::middleware('auth:api')->get('/subscription', function (Request $request) {
    return $request->user();
});
*/

Route::group(
    [
        'prefix' => 'subscription',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {

        Route::get('/activeSubscriptionsBadges', 'SubscriptionController@getActiveSubscriptionsBadges');
        Route::get('/getUnusedBadges', 'SubscriptionController@getUnusedBadges');

        Route::apiResource('/', 'SubscriptionController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);

Route::group(
    [
        'prefix' => 'badge',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::apiResource('/', 'BadgeController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);

Route::group(
    [
        'prefix' => 'passenger',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::apiResource('/', 'PassengerController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);

Route::group(
    [
        'prefix' => 'bus',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::apiResource('/', 'BusController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);

Route::group(
    [
        'prefix' => 'driver',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::apiResource('/', 'DriverController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);

Route::group(
    [
        'prefix' => 'station',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::apiResource('/', 'StationController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);

Route::group(
    [
        'prefix' => 'travelschedule',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::apiResource('/', 'TravelScheduleController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);

Route::group(
    [
        'prefix' => 'access',
        'where' => ['id' => '[0-9]+'],
    ],
    function () {

        // no middleware because added by IOT device, todo add layer of protection
        Route::post('/', [AccessController::class, 'store']);

        Route::group(
            [
                'middleware' => ['auth:api']
            ],
            function () {

                Route::get('/all', 'AccessController@all');
                Route::apiResource('/', 'AccessController')
                    ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
            }
        );
    }
);

Route::group(
    [
        'prefix' => 'bus_device',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::apiResource('/', 'BusDeviceController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);

        Route::delete('/{bus_id}/{device_id}', 'BusDeviceController@detach');
    }
);

Route::group(
    [
        'prefix' => 'sbdevices',
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::get('/', function () {
            $deviceSerial = DeviceSerial::where('designation', "SmartBus")->firstOrFail()->id;
            return Device::where('device_serial_id', $deviceSerial)->with('device_etat')->with('attachedToBus')->get();
        });
    }
);

Route::get('/testWebSocket', [DataCollectionController::class, 'testWebSocket']);
