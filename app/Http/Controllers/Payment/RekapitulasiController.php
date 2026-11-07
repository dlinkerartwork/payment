<?php

namespace App\Http\Controllers\Payment;

use App\Exports\PaymentRekapitulasi;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Customer;
use Excel;

class RekapitulasiController extends Controller
{
    public function index()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Payment Rekapitulasi"]
      ];

      return view('pages.payment.rekapitulasi.index', compact('pageConfigs', 'breadcrumbs'));
    }

    public function post(Request $request)
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Payment Rekapitulasi"]
      ];

      $customer = Customer::all();
      $tahun = $request->tahun;

      return view('pages.payment.rekapitulasi.detail', compact('pageConfigs', 'breadcrumbs','customer','tahun'));
    }

    public function export($tahun)
    {
      return Excel::download(new PaymentRekapitulasi($tahun), 'Payment Rekapitulasi '.$tahun.'.xlsx');
    }
}
