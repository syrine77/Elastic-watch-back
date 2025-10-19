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

Route::group(
    [
        'prefix' => 'system_info',
        'where' => ['id' => '[0-9]+'],
    ],
    function () {
        Route::post('/', 'SystemInfoController@create');
    }
);
Route::group(
    [
        'prefix' => 'system_info',
        'where' => ['id' => '[0-9]+'],
        'middleware' => ['auth:api'],
    ],
    function () {
        Route::post('/all', 'SystemInfoController@index');
    }
);
