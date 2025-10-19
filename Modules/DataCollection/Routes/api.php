<?php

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
        'prefix' => 'datacollection',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::post('/espaces/alertes', 'DataCollectionController@getAlertsByEspace');
        Route::put('/falsePositive/{id}', 'DataCollectionController@updateFalsePositive');
        Route::post('/sites/alertes', 'DataCollectionController@getAlertsBySites');
        Route::post('/devices/alertes', 'DataCollectionController@getAlertsByDevicesOverTime');
        Route::post('/positions/alertes', 'DataCollectionController@getAlertsByPositionsOverTime');
        Route::post('/indices/alertes', 'DataCollectionController@getAlertsByIndicesOverTime');
        Route::get('/all', 'DataCollectionController@all');
        Route::post('/statistiques/datas', 'DataCollectionController@getDataByFilter');

        Route::post('/latestfordevices', 'DataCollectionController@latestForDevices');

        Route::get('/device/{id}', 'DataCollectionController@dataSentByDevice')
            ->where(['id' => '[0-9]+']);

        Route::post('/alerts', 'DataCollectionController@getAlerts');
        Route::get('/alerts/{id}', 'DataCollectionController@getAlert')
            ->where(['id' => '[0-9]+']);

        Route::get('/alertsCount', 'DataCollectionController@getAlertsCount');
        Route::patch('/clear', 'DataCollectionController@clearAlert');

        Route::get('/video/{id}', 'DataCollectionController@getVideo')
            ->where(['id' => '[0-9]+']);

        Route::get('/count', 'DataCollectionController@count');
        Route::get('/dataForSites', 'DataCollectionController@dataForSites');
        Route::get('/dataDetailsForSites', 'DataCollectionController@dataDetailsForSites');
        Route::get('/alertsByDate', 'DataCollectionController@getAlertsByDate');
        Route::post('/notAlerts', 'DataCollectionController@getDataCollections');
        Route::get('/demo/list', 'DataCollectionController@getDataCollectionsForDemo');
        Route::get('/dataForAlertsChartGroupedByLevel', 'DataCollectionController@getDataForAlertsChartGroupedByLevel');
        Route::post('/statByDeviceIndice', 'DataCollectionController@statByDeviceIndice');
        Route::post('/statByDeviceIndiceApi', 'DataCollectionController@statByDeviceIndice_api');
        Route::apiResource('/', 'DataCollectionController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);
Route::get('/moveImages', 'DataCollectionController@moveImages');
Route::post('/system_errors', 'SystemErrorController@store');

Route::get('/secure-image/{filename}', 'DataCollectionController@getFile')->middleware('auth:api');

Route::group(['prefix' => 'datacollection'], function () {
    Route::post('/event', 'DataCollectionController@iot_device_input');
    Route::post('/events', 'DataCollectionController@iot_device_inputs');
});


Route::group(['prefix' => 'system-errors'], function () {
    Route::post('/', 'SystemErrorController@index');
    Route::get('/show/{id}', 'SystemErrorController@show');
    Route::delete('/delete/{id}', 'SystemErrorController@destroy');
    Route::post('/store', 'SystemErrorController@store');
});
Route::get('/storage/dev/{file}')->middleware('restrict.storage');
