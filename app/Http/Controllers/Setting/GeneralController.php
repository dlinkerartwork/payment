<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Setting;
use Response;

class GeneralController extends Controller
{
  public function index()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "Customer"]
    ];
    $data['pageConfigs'] = $pageConfigs;
    $data['breadcrumbs'] = $breadcrumbs;

    $data['prefix_nomor_invoice'] = Setting::where('key', 'prefix_nomor_invoice')->first()->value;
    $data['counter_nomor_invoice'] = Setting::where('key', 'counter_nomor_invoice')->first()->value;
    $data['panjang_nomor_invoice'] = Setting::where('key', 'panjang_nomor_invoice')->first()->value;

    $data['prefix_customer_id'] = Setting::where('key', 'prefix_customer_id')->first()->value;
    $data['counter_customer_id'] = Setting::where('key', 'counter_customer_id')->first()->value;
    $data['panjang_customer_id'] = Setting::where('key', 'panjang_customer_id')->first()->value;

    $data['ip_printer'] = Setting::where('key', 'ip_printer')->first()->value;
    $data['lock_input'] = Setting::where('key', 'lock_input')->first()->value;

    return view('pages.setting.general.index',$data);
  }

  public function update(Request $request)
  {

    $prefix_nomor_invoice = Setting::where('key', 'prefix_nomor_invoice')->first();
    $prefix_nomor_invoice->value = $request->prefix_nomor_invoice;
    $prefix_nomor_invoice->save();

    $counter_nomor_invoice = Setting::where('key', 'counter_nomor_invoice')->first();
    $counter_nomor_invoice->value = $request->counter_nomor_invoice;
    $counter_nomor_invoice->save();

    $panjang_nomor_invoice = Setting::where('key', 'panjang_nomor_invoice')->first();
    $panjang_nomor_invoice->value = $request->panjang_nomor_invoice;
    $panjang_nomor_invoice->save();

    $prefix_customer_id = Setting::where('key', 'prefix_customer_id')->first();
    $prefix_customer_id->value = $request->prefix_customer_id;
    $prefix_customer_id->save();

    $counter_customer_id = Setting::where('key', 'counter_customer_id')->first();
    $counter_customer_id->value = $request->counter_customer_id;
    $counter_customer_id->save();

    $panjang_customer_id = Setting::where('key', 'panjang_customer_id')->first();
    $panjang_customer_id->value = $request->panjang_customer_id;
    $panjang_customer_id->save();

    $ip_printer = Setting::where('key', 'ip_printer')->first();
    $ip_printer->value = $request->ip_printer;
    $ip_printer->save();


    $lock_input = Setting::where('key', 'lock_input')->first();
    $lock_input->value = $request->lock_input;
    $lock_input->save();

    return Response::json(['message' => 'Settings has been saved!'], 200);
  }

}
