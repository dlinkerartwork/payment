<?php

use Illuminate\Http\Request;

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

Route::get('paymentcheck','Api\TestController@paymentcheck')->name('api.paymentcheck');
Route::group(['middleware' => 'auth:sanctum'], function () {
    Route::post('test_print', 'Api\GeneralController@test_print')->name('api.test_print');
    Route::get('customer','Api\GeneralController@getCustomer')->name('api.get_customer');
    Route::post('print_invoice', 'Api\GeneralController@print_invoice')->name('api.print_invoice');
});
