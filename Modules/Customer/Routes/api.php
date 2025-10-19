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
        'prefix' => 'customers',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        //Route::post('', 'TaskController@store')->middleware('enforcer:task,create');
        Route::get('/all', 'CustomerController@all');
        Route::apiResource('/', 'CustomerController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
            //->middleware('enforcer:blog,manage');
    }
);
