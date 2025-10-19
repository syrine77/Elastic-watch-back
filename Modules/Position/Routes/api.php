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
*/

// Route::middleware('auth:api')->get('/position', function (Request $request) {
//     return $request->user();
// });

Route::group(
    [
        'prefix' => 'positions',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::get('/all', 'PositionController@all');
        Route::get('/{id}/data', 'PositionController@getPositionData') // ***********************
            ->where(['id' => '[0-9]+']);

        Route::get('/{id}/devices/data', 'PositionController@DevicesOfPositionWithLatestData')
            ->where(['id' => '[0-9]+']);

        Route::get('/{id}/devices/latest', 'PositionController@DevicesOfPositionWithLatestDataAndImages') //used in the mobile app
            ->where(['id' => '[0-9]+']);

        Route::get('/{id}/datas', 'PositionController@positionDataGroupedByDevice')
            ->where(['id' => '[0-9]+']);
        Route::get('/datas/paginated/{id}', 'PositionController@dataCollectedPaginated') // ***********************
            ->where(['id' => '[0-9]+']);

        Route::apiResource('/', 'PositionController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
        //->middleware('enforcer:blog,manage');

        //update api used in mobile app
        Route::put('/update/{id}', 'PositionController@updatePosition');

        Route::get('/items', 'PositionController@allPositions');
        Route::get('/data', 'PositionController@getPositionsData');
    }
);

Route::group(
    [
        'prefix' => 'position_device',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {

        Route::get('/all', 'PositionDeviceController@all');
        Route::get('/position/{id}', 'PositionDeviceController@devicesInPosition')
            ->where(['id' => '[0-9]+']);
        Route::get('/devices/{id}', 'PositionDeviceController@devicesWithSubDevicesInPosition')
            ->where(['id' => '[0-9]+']);

        //Route::get('/position/{id}/data', 'PositionDeviceController@positionDataGroupedByDevice') // ****************
        //    ->where(['id' => '[0-9]+']);

        Route::delete('/{position_id}/{device_id}', 'PositionDeviceController@detachPositionDevice')
            ->where([
                'position_id' => '[0-9]+',
                'device_id' => '[0-9]+'
            ]);

        Route::apiResource('/', 'PositionDeviceController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
        //->middleware('enforcer:blog,manage');


        Route::get('/getPositions', 'PositionDeviceController@getPositions');
        Route::get('/rules/{position_id}', 'PositionDeviceController@getPositionsIndices');
    }
);

Route::group(
    [
        'prefix' => 'positionsHasIndices',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::get('/all', 'PositionHasIndiceController@all');
        Route::get('/position/{id}', 'PositionHasIndiceController@getOnePositionIndices');
        Route::post('/collectedDataOverTime', 'PositionHasIndiceController@positionCollectedDataOverTime');
        Route::apiResource('/', 'PositionHasIndiceController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
        //->middleware('enforcer:blog,manage');
        Route::put('/edit-rule/{id}', 'PositionHasIndiceController@update');
    }
);
