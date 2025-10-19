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


Route::middleware('auth:api')->get('/DeviceSerialHasIndexhasindex', function (Request $request) {
    return $request->user();
});
*/

Route::group(
    [
        'prefix' => 'DeviceSerialHasIndex',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        //Route::post('', 'TaskController@store')->middleware('enforcer:task,create');
        Route::get('/all', 'DeviceSerialHasIndexController@all');
        //we already have all 5alini nfahmek

        Route::get('/serial/{id}', 'DeviceSerialHasIndexController@getBySerialId')
            ->where(['id' => '[0-9]+']);

        Route::post('/serial/indices', 'DeviceSerialHasIndexController@getBySerialIds');


        //Route::get('/allReq', 'DeviceSerialHasIndexController@allReq');
        // Route::post('/', 'DeviceSerialHasIndexController@store');
        Route::apiResource('/', 'DeviceSerialHasIndexController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);

        //->middleware('enforcer:blog,manage');
    }
);

Route::group(
    ['prefix' => 'DeviceSerialHasIndex'],
    function () {
        Route::get('/serial/{id}/{token}', 'DeviceSerialHasIndexController@getBySerialIdAndToken');
    }
);
