<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Customer;
use App\Models\Invoice;
use Carbon\Carbon;
use App\Models\Setting;
use Auth;
use Illuminate\Support\Facades\DB;

class CariPelangganController extends Controller
{
  public function index()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "Cari Pelanggan"]
    ];

    $customer = Customer::all();

    return view('pages.payment.cari_pelanggan.index', compact('pageConfigs', 'breadcrumbs', 'customer'));
  }

  public function show(Request $request)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "Cari Pelanggan"]
    ];
    $langganan = DB::table('customer')
	  ->select('customer.id', 'customer.cust_id', 'customer.no_identitas', 'customer.nama', 'customer.alias', 'customer.alamat', 'customer.hp', 'langganan.id as lgn_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'langganan.harga', 'langganan.pajak','langganan.harga_pajak', 'langganan.username', 'langganan.status')
	  ->join('langganan','customer.id','langganan.customer_id')
	  ->join('layanan','layanan.id','langganan.layanan_id')
    ->where('customer.id','=',$request->customer)
	  ->orderby('customer.id','ASC')
	  ->get(['customer.id', 'customer.cust_id']);
    
    $customer = Customer::find($request->customer);
    
    $invoice = Invoice::select('invoice.nama_layanan','invoice.harga', 'invoice.bayar', 'invoice.payment_date', 'invoice.langganan_id','users.name as nama_user')
    ->join('users','users.id', '=','invoice.user_id')
    ->join('langganan','langganan.id','=','invoice.langganan_id')
    ->where('invoice.customer_id','=',$request->customer)
    ->orderby('invoice.payment_date','DESC')
    ->get();
    // return dd($invoice);
    return view('pages.payment.cari_pelanggan.show', compact('pageConfigs', 'breadcrumbs', 'customer','langganan', 'invoice'));
  }
}
