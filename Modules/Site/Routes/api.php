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

// Route::middleware('auth:api')->get('/site', function (Request $request) {
//     return $request->user();
// });


Route::group(
    [
        'prefix' => 'sites',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        //Route::post('', 'TaskController@store')->middleware('enforcer:task,create');
        Route::get('/all', 'SiteController@all');
        Route::apiResource('/', 'SiteController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
            //->middleware('enforcer:blog,manage');
    }
);