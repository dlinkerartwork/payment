<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Exports\PaymentHistory;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Customer;
use App\Models\Langganan;
use App\Models\Layanan;
use App\Mikromon;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Auth;
use Excel;
use Carbon\Carbon;

class HistoryPaymentController extends Controller
{

  // Presentation-only grouping; never merge invoices lacking a receipt number.
  private function receiptGroups($rows)
  {
    return $rows->groupBy(function ($row) {
      if (!$row->nomor) {
        return 'row:' . $row->id;
      }
      return 'receipt:' . $row->customer_id . ':' . $row->user_id . ':' . $row->nomor;
    });
  }


  public function input()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    $user = User::all();

    return view('pages.payment.history.input', compact('pageConfigs', 'breadcrumbs', 'user'));
  }

  public function history_input(Request $request)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];
    
    $raw_start_date = explode('/',$request->tanggal_awal);
    $raw_finish_date = explode('/',$request->tanggal_akhir);
    $start_date = Carbon::create((int)$raw_start_date[2], (int)$raw_start_date[1], (int)$raw_start_date[0], 00,00,00);
    $finish_date = Carbon::create((int)$raw_finish_date[2], (int)$raw_finish_date[1], (int)$raw_finish_date[0], 23,59,59);

    // echo $request->petugas();return; 
    if ($request->petugas==-1) {
      // $invoice = Invoice::where('payment_date', '>=',$start_date)->where('payment_date', '<=',$finish_date)->get();
      $invoice = DB::table('invoice')->select('invoice.id','invoice.customer_id','invoice.user_id','invoice.nomor','invoice.nama_layanan','customer.cust_id','customer.nama as nama_customer','customer.alias','invoice.harga','invoice.bayar','invoice.payment_date','users.name as user_name')
                                     ->join('customer','customer.id','invoice.customer_id')
                                     ->join('users','users.id','invoice.user_id')
                                     ->where('payment_date', '>=',$start_date)->where('payment_date', '<=',$finish_date)->get();
    }else {
      // $invoice = Invoice::where('user_id', $request->petugas)->where('payment_date', '>=',$start_date)->where('payment_date', '<=',$finish_date)->get();
      $invoice = DB::table('invoice')->select('invoice.id','invoice.customer_id','invoice.user_id','invoice.nomor','invoice.nama_layanan','customer.cust_id','customer.nama as nama_customer','customer.alias','invoice.harga','invoice.bayar','invoice.payment_date','users.name as user_name')
                                     ->join('customer','customer.id','invoice.customer_id')
                                     ->join('users','users.id','invoice.user_id')
                                     ->where('user_id', $request->petugas)->where('payment_date', '>=',$start_date)->where('payment_date', '<=',$finish_date)->get();
    }
	// return dd($invoice);
    $petugas = $request->petugas;
    $receiptGroups = $this->receiptGroups($invoice);
    return view('pages.payment.history.result_input', compact('pageConfigs', 'breadcrumbs', 'invoice', 'receiptGroups', 'start_date', 'finish_date', 'petugas'));
  }

  
  public function index()
  {
    if (Auth::user()->hasRole(['Administrator','konter'])) {
      return redirect(route('payment_history.input'));
    }
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    if (Auth::user()->hasRole('Administrator')) {
      $invoice = Invoice::all();
    }else {
      $invoice = Invoice::where('user_id', Auth::id())->get();
    }

    $receiptGroups = $this->receiptGroups($invoice);
    return view('pages.payment.history.index', compact('pageConfigs', 'breadcrumbs', 'invoice', 'receiptGroups'));
  }

  public function show($id)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    $invoice = Invoice::with(['customer', 'user'])->findOrFail($id);
    // A receipt number may have multiple service lines. Scope by customer as
    // well to avoid accidentally combining unrelated historical records.
    $invoiceItems = $invoice->nomor
      ? Invoice::where('nomor', $invoice->nomor)
          ->where('customer_id', $invoice->customer_id)
          ->where('user_id', $invoice->user_id)
          ->orderBy('id')
          ->get()
      : collect([$invoice]);
    $totalHarga = $invoiceItems->sum('harga');
    $totalBayar = $invoiceItems->sum('bayar');

    return view('pages.payment.history.detail', compact(
      'pageConfigs', 'breadcrumbs', 'invoice', 'invoiceItems',
      'totalHarga', 'totalBayar'
    ));
  }

  public function edit($id)
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "History Payment"]
    ];

    $invoice = Invoice::find($id);
    return view('pages.payment.history.edit', compact('pageConfigs', 'breadcrumbs', 'invoice'));
  }

  public function update(Request $request,$id)
  {
    $invoice = Invoice::find($id);
    $invoice->bayar = $request->nominal_baru;
    $invoice->save();
    return redirect(route('payment_history.show',$invoice->id))->with('success','Nominal pembayaran berhasil diubah!');
  }

  public function delete(Request $request)
  {
    $invoice = Invoice::find($request->id);

    $customer = Customer::find($invoice->customer_id);
    $langganan_id= $invoice->langganan_id;
    $langganan = Langganan::find($langganan_id);
    
    if($langganan){
      $mikro = New Mikromon();
      $res = $mikro->updateMikrotik($langganan_id,$customer->cust_id,0,$langganan->username?$langganan->username:null);
      $stat = explode(',',$res);
			if($stat[0] == "success"){
        $langganan->status = 0;
        $langganan->save();
        $invoice->delete();
        return redirect(route('payment_history.index'))->with('success','Invoice has been deleted!');
      }
    }

    return redirect(route('payment_history.index'))->with('error','Cannot delete Invoice!');
  }
  
  public function deletemultiple(Request $request)
  {
      $ids = $request->ids;

      if (!$ids) {
          return back()->with('error', 'Tidak ada invoice yang dipilih');
      }
      foreach($ids as $id){
        $invoice = Invoice::find($id);

        $customer = Customer::find($invoice->customer_id);
        $langganan_id= $invoice->langganan_id;
        $langganan = Langganan::find($langganan_id);
        
        if($langganan){
          $mikro = New Mikromon();
          $res = $mikro->updateMikrotik($langganan_id,$customer->cust_id,0,$langganan->username?$langganan->username:null);
          $stat = explode(',',$res);
          if($stat[0] == "success"){
            $langganan->status = 0;
            $langganan->save();
            $invoice->delete();
            
          }else{
            return redirect(route('payment_history.index'))->with('error',$stat[1]);
          }
        }
      }
      
      // Invoice::whereIn('id', $ids)->delete();

      return back()->with('success', count($ids) . ' invoice berhasil dihapus');
  }
  

  public function export()
  {
    return Excel::download(new PaymentHistory, 'Payment History.xlsx');
  }

  public function export_input(Request $request)
  {
    return Excel::download(new PaymentHistory($request->start_date,$request->finish_date,$request->petugas), 'Payment History.xlsx');
  }
}
