<?php

namespace App\Http\Controllers\Masterdata;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Customer;
use App\Models\Invoice;
use Carbon\Carbon;
use App\Mikromon;
use App\Models\Setting;
use Auth;
use Illuminate\Support\Facades\DB;

class HotspotController extends Controller
{
  public function index()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "Hotspot"]
    ];

    $customer = Customer::join('langganan', 'customer.id', '=', 'langganan.customer_id')
      ->join('layanan','layanan.id','=','langganan.layanan_id')
      ->select('customer.*')
      ->where('layanan.nama','like','%Hotspot%')
      ->where('layanan.nama','not like','%binding%')
      ->get();

    return view('pages.masterdata.hotspot.index', compact('pageConfigs', 'breadcrumbs', 'customer'));
  }

  public function show(Request $request)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "Hotspot"]
    ];
    $langganan = DB::table('customer')
	  ->select('customer.id as customer_id', 'customer.cust_id', 'customer.no_identitas', 'customer.nama', 'customer.alias', 'customer.alamat', 'customer.hp', 'langganan.id as lgn_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'langganan.harga', 'langganan.pajak','langganan.harga_pajak', 'langganan.username', 'langganan.status')
	  ->join('langganan','customer.id','langganan.customer_id')
	  ->join('layanan','layanan.id','langganan.layanan_id')
    ->where('customer.id','=',$request->customer)
    ->where('layanan.nama','like','%Hotspot%')
    ->where('layanan.nama','not like','%binding%')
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
    return view('pages.masterdata.hotspot.index', compact('pageConfigs', 'breadcrumbs', 'customer'));
    //return view('pages.masterdata.hotspot.show', compact('pageConfigs', 'breadcrumbs', 'customer','langganan', 'invoice'));
  }

  public function removehotspotactive(Request $request){
    $res="";
    $langganan = DB::table('customer')
	  ->select('customer.id', 'customer.cust_id', 'customer.no_identitas', 'customer.nama', 'customer.alias', 'customer.alamat', 'customer.hp', 'langganan.id as lgn_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'langganan.harga', 'langganan.pajak','langganan.harga_pajak', 'langganan.username', 'langganan.status')
	  ->join('langganan','customer.id','langganan.customer_id')
	  ->join('layanan','layanan.id','langganan.layanan_id')
    ->where('customer.id','=',$request->customer_id)
    ->where('layanan.nama','like','%Hotspot%')
    ->where('layanan.nama','not like','%binding%')
	  ->orderby('customer.id','ASC')
	  ->get(['customer.id', 'customer.cust_id']);
     
    
    $mikrohotspot=New Mikromon();
    $res.=$mikrohotspot->removeactive($langganan);
    return response()->json($res);
    // return view('pages.masterdata.hotspot.show', compact('pageConfigs', 'breadcrumbs', 'customer','langganan', 'invoice', 'res'));
  }

}
