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
        'prefix' => 'notifications',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {

        //Route::get('/all', 'NotificationController@all');
        Route::apiResource('/', 'NotificationController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);

        Route::get('/getAll', 'NotificationController@getNotifications');
        Route::get('/getNotifications', 'NotificationController@getNotificationsAPI');
        Route::put('/{id}/markAsRead', 'NotificationController@markAsRead');
        Route::put('/markAllAsRead', 'NotificationController@markAllAsRead');
    }
);
