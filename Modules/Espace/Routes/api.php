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

/*Route::middleware('auth:api')->get('/espace', function (Request $request) {
    return $request->user();
});*/


Route::group(
    [
        'prefix' => 'espace',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::put('/remove-drawing/{id}', 'EspaceController@removeDrawing');
        Route::get('/all', 'EspaceController@all');
        Route::post('/update/{id}', 'EspaceController@update');
        Route::apiResource('/', 'EspaceController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);


Route::group(
    [
        'prefix' => 'natures',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {

        Route::get('/all', 'NatureController@all');
        Route::put('/update/{id}', 'NatureController@update');
        Route::apiResource('/', 'NatureController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);
