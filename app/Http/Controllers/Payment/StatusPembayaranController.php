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

      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Status Pembayaran"]
      ];
      
      $customer = Customer::all();
      // $langganan = DB::table('customer')
      // ->select('customer.id', 'customer.cust_id', 'customer.no_identitas', 'customer.nama', 'customer.alias', 'customer.alamat', 'customer.hp', 'langganan.id as langganan_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'langganan.harga', 'langganan.harga_pajak', 'langganan.username', 'langganan.status')
      // ->join('langganan','customer.id','langganan.customer_id')
      // ->join('layanan','layanan.id','langganan.layanan_id')
      // ->orderby('customer.id','ASC')
      // ->get(['customer.id', 'customer.cust_id']);
      $langganan = Langganan::all();
      $arrbln=['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      $tahun = $request->tahun;
      $bulan = $request->bulan;
      $status = $request->status;
      $layanan_id = $request->jenis_layanan;
      $carbonDate = Carbon::create(null,$bulan);   
      $bln = $carbonDate->isoFormat('MMMM');
      $carbonDate2 = Carbon::create(null,$bulan-1);   
      $bln2 = $carbonDate2->isoFormat('MMMM');

      return view('pages.payment.status_pembayaran.result', compact('pageConfigs', 'breadcrumbs','customer','langganan','tahun','bulan','status','layanan_id','bln','bln2'));
    }
}
