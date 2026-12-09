<?php
use App\Http\Controllers\LanguageController;
use App\Mikromon;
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


Auth::routes(['register' => false,'password.request' => false, 'reset' => false]);
Route::get('/getlist', [Mikromon::class, 'getIpAddressList'])->name('getIpAddressList');
Route::group(['middleware' => ['auth','status']], function(){
  
   Route::get('/', 'DashboardController@index')->name('dashboard.index');
  //Route::get('/', 'Payment\InputPaymentController@index')->name('payment_input.index')->middleware(['permission:Payment Input']);
  Route::get('/profile', 'ProfileController@index')->name('profile.index')->middleware(['role:Administrator']);
  Route::put('/profile', 'ProfileController@update')->name('profile.update')->middleware(['role:Administrator']);
  
  Route::get('/testing', 'TestingController@index')->name('testing.index')->middleware(['permission:Master Data Permission Read']);
  Route::get('/authorization/permission', 'Masterdata\Authorization\PermissionController@permission')->name('permission.index');
  Route::post('/authorization/permission', 'Masterdata\Authorization\PermissionController@permission_post')->name('permission.post')->middleware(['permission:Master Data Permission Create']);
  Route::delete('/authorization/permission', 'Masterdata\Authorization\PermissionController@permission_delete')->name('permission.delete')->middleware(['permission:Master Data Permission Delete']);
  Route::put('/authorization/permission/{id}', 'Masterdata\Authorization\PermissionController@permission_update')->name('permission.update')->middleware(['permission:Master Data Permission Update']);

  Route::get('/authorization/role', 'Masterdata\Authorization\RoleController@index')->name('role.index')->middleware(['permission:Master Data Role Read']);
  Route::get('/authorization/role/tambah', 'Masterdata\Authorization\RoleController@add_role')->name('role.tambah')->middleware(['permission:Master Data Role Create']);
  Route::post('/authorization/role/tambah', 'Masterdata\Authorization\RoleController@post')->name('role.post')->middleware(['permission:Master Data Role Create']);
  Route::get('/authorization/role/edit/{id}', 'Masterdata\Authorization\RoleController@edit_role')->name('role.edit')->middleware(['permission:Master Data Role Update']);
  Route::put('/authorization/role/edit/{id}', 'Masterdata\Authorization\RoleController@update_role')->name('role.update')->middleware(['permission:Master Data Role Update']);
  Route::delete('/authorization/role/delete', 'Masterdata\Authorization\RoleController@delete_role')->name('role.delete')->middleware(['permission:Master Data Role Delete']);

  Route::get('/layanan', 'Masterdata\LayananController@index')->name('layanan.index')->middleware(['permission:Master Data Layanan Read']);
  Route::post('/layanan', 'Masterdata\LayananController@post')->name('layanan.post')->middleware(['permission:Master Data Layanan Create']);
  Route::put('/layanan/{id}', 'Masterdata\LayananController@update')->name('layanan.update')->middleware(['permission:Master Data Layanan Update']);
  Route::delete('/layanan', 'Masterdata\LayananController@delete')->name('layanan.delete')->middleware(['permission:Master Data Layanan Delete']);

  Route::get('/user', 'Masterdata\UserController@index')->name('user.index')->middleware(['permission:Master Data User Read']);
  Route::get('/user/tambah', 'Masterdata\UserController@add')->name('user.tambah')->middleware(['permission:Master Data User Create']);
  Route::post('/user/tambah', 'Masterdata\UserController@post')->name('user.post')->middleware(['permission:Master Data User Create']);
  Route::get('/user/edit/{id}', 'Masterdata\UserController@edit')->name('user.edit')->middleware(['permission:Master Data User Update']);
  Route::put('/user/edit/{id}', 'Masterdata\UserController@update')->name('user.update')->middleware(['permission:Master Data User Update']);
  Route::delete('/user/delete', 'Masterdata\UserController@delete')->name('user.delete')->middleware(['permission:Master Data User Delete']);
  Route::post('/user/block', 'Masterdata\UserController@block')->name('user.block')->middleware(['permission:Master Data User Block']);
  Route::post('/user/activate', 'Masterdata\UserController@active')->name('user.activate')->middleware(['permission:Master Data User Block']);

  Route::get('/setting/general', 'Setting\GeneralController@index')->name('setting_general.index')->middleware(['permission:Setting General Read']);
  Route::put('/setting/general', 'Setting\GeneralController@update')->name('setting_general.update')->middleware(['permission:Setting General Update']);


  Route::get('/customer', 'Masterdata\CustomerController@index')->name('customer.index')->middleware(['permission:Master Data Customer Read']);
  Route::get('/customer/tambah', 'Masterdata\CustomerController@add')->name('customer.tambah')->middleware(['permission:Master Data Customer Create']);
  Route::post('/customer/tambah', 'Masterdata\CustomerController@post')->name('customer.post')->middleware(['permission:Master Data Customer Create']);
  Route::get('/customer/edit/{id}', 'Masterdata\CustomerController@edit')->name('customer.edit')->middleware(['permission:Master Data Customer Update']);
  Route::put('/customer/edit/{id}', 'Masterdata\CustomerController@update')->name('customer.put')->middleware(['permission:Master Data Customer Update']);
  Route::delete('/customer/delete', 'Masterdata\CustomerController@delete')->name('customer.delete')->middleware(['permission:Master Data Customer Delete']);
  Route::post('/customer/setoffline', 'Masterdata\CustomerController@setoffline')->name('customer.setoffline')->middleware(['permission:Master Data Customer Block']);
  Route::post('/customer/setonline', 'Masterdata\CustomerController@setonline')->name('customer.setonline')->middleware(['permission:Master Data Customer Block']);
  Route::get('/customer/cekdata/{data}', 'Masterdata\CustomerController@cekdata')->name('customer.cekdata')->middleware(['permission:Master Data Customer Read']);
  
  Route::group(['middleware' => ['lock_input']], function(){
    Route::get('/payment/input', 'Payment\InputPaymentController@index')->name('payment_input.index')->middleware(['permission:Payment Input']);
    // Customer details for the session-authenticated payment form (API token not required).
    Route::get('/payment/customer-details', 'Api\GeneralController@getCustomer')->name('payment_input.customer_details')->middleware(['permission:Payment Input']);
    Route::post('/payment/print-receipt', 'Api\GeneralController@print_invoice')->name('payment_input.print_receipt')->middleware(['permission:Payment Input']);
    Route::post('/payment/input', 'Payment\InputPaymentController@payment')->name('payment_input.payment')->middleware(['permission:Payment Input']);
    Route::post('/payment/prepaid', 'Payment\InputPaymentController@prepaid')->name('payment_input.prepaid')->middleware(['permission:Payment Input']);
	// Route::post('/payment/input', 'Payment\InputPaymentController@payall')->name('payment_input.payall')->middleware(['permission:Payment Input']);
  });

  Route::get('/payment/history/export', 'Payment\HistoryPaymentController@export')->name('payment_history.export')->middleware(['permission:Payment History Read']);
  Route::post('/payment/history/print-receipt', 'Api\GeneralController@print_invoice')->name('payment_history.print_receipt')->middleware(['permission:Payment History Read']);
  Route::get('/payment/history', 'Payment\HistoryPaymentController@index')->name('payment_history.index')->middleware(['permission:Payment History Read']);
  Route::get('/payment/history/input', 'Payment\HistoryPaymentController@input')->name('payment_history.input')->middleware(['role:Administrator|konter']);
  Route::post('/payment/history/input', 'Payment\HistoryPaymentController@history_input')->name('payment_history.result')->middleware(['role:Administrator|konter']);
  Route::post('/payment/history/export', 'Payment\HistoryPaymentController@export_input')->name('payment_history.result_export')->middleware(['role:Administrator|konter']);
  Route::get('/payment/history/{id}', 'Payment\HistoryPaymentController@show')->name('payment_history.show')->middleware(['permission:Payment History Read']);
  Route::delete('/payment/history', 'Payment\HistoryPaymentController@delete')->name('payment_history.delete')->middleware(['permission:Payment History Delete']);
  Route::post('/payment/history/deletemultiple', 'Payment\HistoryPaymentController@deletemultiple')->name('payment_history.deletemultiple')->middleware(['permission:Payment History Delete']);
  Route::get('/payment/edit/{id}', 'Payment\HistoryPaymentController@edit')->name('payment_history.edit')->middleware(['permission:Payment History Update']);
  Route::put('/payment/edit/{id}', 'Payment\HistoryPaymentController@update')->name('payment_history.update')->middleware(['permission:Payment History Update']);
  
  Route::get('/payment/rekapitulasi', 'Payment\RekapitulasiController@index')->name('payment_rekapitulasi.index')->middleware(['permission:Payment Rekapitulasi']);
  Route::get('/payment/rekapitulasi/export/{tahun}', 'Payment\RekapitulasiController@export')->name('payment_rekapitulasi.export')->middleware(['permission:Payment Rekapitulasi']);
  Route::get('/payment/rekapitulasi/kas/{tahun}', 'Payment\RekapitulasiController@cashReceipts')->name('payment_rekapitulasi.cash_receipts')->middleware(['permission:Payment Rekapitulasi']);
  Route::post('/payment/rekapitulasi', 'Payment\RekapitulasiController@post')->name('payment_rekapitulasi.post')->middleware(['permission:Payment Rekapitulasi']);

  Route::get('/payment/status', 'Payment\StatusPembayaranController@index')->name('status_pembayaran.index')->middleware(['permission:Status Pembayaran']);
  Route::post('/payment/status', 'Payment\StatusPembayaranController@post')->name('status_pembayaran.post')->middleware(['permission:Status Pembayaran']);

  Route::get('/payment/cari_pelanggan', 'Payment\CariPelangganController@index')->name('cari_pelanggan.index')->middleware(['permission:Cari Pelanggan']);
  Route::post('/payment/cari_pelanggan', 'Payment\CariPelangganController@show')->name('cari_pelanggan.show')->middleware(['permission:Cari Pelanggan']);

  Route::get('/hotspot', 'Masterdata\HotspotController@index')->name('hotspot.index')->middleware(['permission:Master Data Hotspot Update']);
  Route::post('/hotspot', 'Masterdata\HotspotController@show')->name('hotspot.show')->middleware(['permission:Master Data Hotspot Update']);
  Route::post('/hotspot/remove/active', 'Masterdata\HotspotController@removehotspotactive')->name('hotspot.removehotspotactive')->middleware(['permission:Master Data Hotspot Update']);

  Route::get('/connection', 'Masterdata\ConnectionController@index')->name('connection.index')->middleware(['permission:Master Data Customer Read']);
  Route::post('/connection/setonline', 'Masterdata\ConnectionController@setonline')->name('connection.setonline')->middleware(['permission:Master Data Customer Read']);
  Route::post('/connection/setoffline', 'Masterdata\ConnectionController@setoffline')->name('connection.setoffline')->middleware(['permission:Master Data Customer Read']);
});

// locale route
Route::get('lang/{locale}',[LanguageController::class, 'swap']);
