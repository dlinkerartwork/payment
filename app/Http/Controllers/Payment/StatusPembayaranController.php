<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Customer;
use App\Models\Langganan;
use App\Models\Layanan;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
class StatusPembayaranController extends Controller
{
    public function index()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Status Pembayaran"]
      ];
      $now = Carbon::now();
      $bulan = $now->month;
      $tahun = $now->year;
      return view('pages.payment.status_pembayaran.index', compact('pageConfigs', 'breadcrumbs', 'bulan', 'tahun'));
    }

    public function post(Request $request)
    {
      $validated = $request->validate([
        'tahun' => 'required|integer|between:2022,2050',
        'bulan' => 'required|integer|between:1,12',
        'jenis_layanan' => 'required|integer|exists:layanan,id',
      ]);

      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')],
        ["name" => "Status Pembayaran"]
      ];

      $tahun = (int) $validated['tahun'];
      $bulan = (int) $validated['bulan'];
      $layanan_id = (int) $validated['jenis_layanan'];
      $current = Carbon::create($tahun, $bulan, 1)->startOfDay();
      $previous = $current->copy()->subMonth();
      $next = $current->copy()->addMonth();
      $bln = $current->isoFormat('MMMM');
      $bln2 = $previous->isoFormat('MMMM YYYY');

      // Each physical subscription is a separate bill. Keep the existing
      // service category 2 grouping without combining different subscriptions.
      $serviceIds = $layanan_id === 2 ? [2, 14, 15, 16, 17, 18] : [$layanan_id];
      $subscriptions = DB::table('langganan')
        ->join('customer', 'customer.id', '=', 'langganan.customer_id')
        ->join('layanan', 'layanan.id', '=', 'langganan.layanan_id')
        ->whereIn('langganan.layanan_id', $serviceIds)
        ->select(
          'langganan.id', 'langganan.harga', 'langganan.harga_pajak',
          'customer.cust_id', 'customer.nama as customer_nama',
          'customer.no_identitas', 'customer.alamat',
          'layanan.nama as layanan_nama'
        )->orderBy('customer.cust_id')->orderBy('langganan.id')->get();

      // Use the new billing period when present; older payments continue to
      // use the legacy payment_date, which must not be rewritten.
      $periodExpression = 'COALESCE(invoice.billing_period, DATE(invoice.payment_date))';
      $paidByPeriod = DB::table('invoice')
        ->select('langganan_id')
        ->selectRaw('DATE_FORMAT(' . $periodExpression . ', "%Y-%m") as periode')
        ->selectRaw('COALESCE(SUM(bayar), 0) as total_bayar')
        ->whereRaw($periodExpression . ' >= ?', [$previous->toDateString()])
        ->whereRaw($periodExpression . ' < ?', [$next->toDateString()])
        ->groupBy('langganan_id')
        ->groupBy(DB::raw('DATE_FORMAT(' . $periodExpression . ', "%Y-%m")'))
        ->get()
        ->groupBy('langganan_id');

      $currentKey = $current->format('Y-m');
      $previousKey = $previous->format('Y-m');
      $rows = $subscriptions->map(function ($subscription) use ($paidByPeriod, $currentKey, $previousKey) {
        $amounts = $paidByPeriod->get($subscription->id, collect())->keyBy('periode');
        $charge = (float) $subscription->harga + (float) $subscription->harga_pajak;
        $paidCurrent = $amounts->has($currentKey) ? (float) $amounts->get($currentKey)->total_bayar : 0;
        $paidPrevious = $amounts->has($previousKey) ? (float) $amounts->get($previousKey)->total_bayar : 0;
        $subscription->tagihan = $charge;
        $subscription->bayar_bulan_ini = $paidCurrent;
        $subscription->bayar_bulan_lalu = $paidPrevious;
        $subscription->sisa_tagihan = max(0, $charge - $paidCurrent);
        $subscription->status_bulan_ini = $charge > 0 && $paidCurrent >= $charge ? 'Lunas' : 'Belum Lunas';
        $subscription->status_bulan_lalu = $charge > 0 && $paidPrevious >= $charge ? 'Lunas' : 'Belum Lunas';
        return $subscription;
      });

      return view('pages.payment.status_pembayaran.result', compact(
        'pageConfigs', 'breadcrumbs', 'tahun', 'bulan', 'layanan_id',
        'bln', 'bln2', 'rows'
      ));
    }
}
