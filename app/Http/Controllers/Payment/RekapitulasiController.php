<?php

namespace App\Http\Controllers\Payment;

use App\Exports\PaymentRekapitulasi;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Customer;
use App\Services\PaymentAnnualRecap;
use Illuminate\Support\Facades\DB;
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

      $request->validate(['tahun' => 'required|integer|between:2022,2050']);
      $tahun = (int) $request->tahun;
      $recap = (new PaymentAnnualRecap())->build($tahun);
      return view('pages.payment.rekapitulasi.detail',
        array_merge(compact('pageConfigs', 'breadcrumbs', 'tahun'), $recap));

    }

    public function export($tahun)
    {
      return Excel::download(new PaymentRekapitulasi($tahun), 'Payment Rekapitulasi '.$tahun.'.xlsx');
    }
    /**
     * Cash receipts only. Historic invoices without received_at are explicitly
     * excluded: their actual receipt date cannot be safely inferred.
     */
    public function cashReceipts($tahun)
    {
      if (!preg_match('/^(20[0-9]{2})$/', (string) $tahun)) {
        abort(404);
      }

      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')],
        ["link" => route('payment_rekapitulasi.index'), "name" => "Payment Rekapitulasi"],
        ["name" => "Penerimaan Kas"]
      ];

      $monthly = DB::table('invoice')
        ->selectRaw('MONTH(received_at) AS bulan, COUNT(*) AS jumlah_detail, COALESCE(SUM(bayar),0) AS total_bayar')
        ->whereNotNull('received_at')
        ->whereYear('received_at', (int) $tahun)
        ->groupBy(DB::raw('MONTH(received_at)'))
        ->get()
        ->keyBy('bulan');

      // Count unknown-date records separately; do not assign them to a month.
      $unknownDateCount = DB::table('invoice')->whereNull('received_at')->count();

      return view('pages.payment.rekapitulasi.cash_receipts', compact(
        'pageConfigs', 'breadcrumbs', 'tahun', 'monthly', 'unknownDateCount'
      ));
    }

}
