<?php

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});
Route::get('/generate', function () {
    \Artisan::call('migrate');
    \Artisan::call('l5-swagger:generate');
    dd('generated');
});

Route::get('/test-sentry/monitoring', function () {
    return 5/0;
});


