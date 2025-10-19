<?php

use Illuminate\Support\Facades\Route;

Route::group(
    [
        'prefix' => 'Indice',
        'where' => ['id' => '[0-9]+'],
        'middleware' => 'auth:api',
    ],
    function () {
        Route::apiResource('/', 'IndiceController')
            ->parameters(['' => 'id'])->where(['id' => '[0-9]+']);
    }
);
