<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Langganan;
use App\Models\Layanan;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Mikromon;
use Illuminate\Support\Str;
class TestController extends BaseController
{
    public function setstatus(){
        // Set Offline Semua Customer 
        $layanan = Layanan::get();
        $res = "";
        foreach ($layanan as $lyn){
            //Selain FTTH
            if (!Str::contains($lyn->nama,"FTTH")){ 
            
                $langganan = Langganan::select('langganan.id as langganan_id', 'layanan.nama as nama_layanan', 'langganan.layanan_id', 'customer.cust_id','langganan.username')
                ->distinct()
                ->join('customer','customer.id','=','langganan.customer_id')
                ->join('layanan','layanan.id','langganan.layanan_id')
                ->where('langganan.layanan_id','=',$lyn->id)
                ->orderby('customer.id','ASC')
                ->groupby('langganan_id')
                ->get();
                
                $mikro=New Mikromon();
                $res.=$mikro->setMikrotik($langganan,$lyn->nama,0);
            }
        }

        // Mulai Set Online yang sudah bbbbbbbb bayar
        $start_date = Carbon::create(date("Y"),date("m"), 1, 00,00,00);
        $finish_date = Carbon::create(date("Y"),date("m"), 8, 23,59,59);
        foreach ($layanan as $lyn){
            //Selain FTTH
            if (!Str::contains($lyn->nama,"FTTH")){
                $invoice = Invoice::select('langganan.layanan_id','invoice.customer_id','invoice.langganan_id as langganan_id','customer.cust_id','langganan.username','layanan.nama as nama_layanan')
                ->join('customer','customer.id','=','invoice.customer_id')
                ->join('langganan','langganan.id','=','invoice.langganan_id')
                ->join('layanan','layanan.id','=','langganan.layanan_id')
                ->where('langganan.layanan_id','=',$lyn->id)
                ->where('invoice.payment_date', '>=',$start_date)
                ->where('invoice.payment_date', '<=',$finish_date)
                ->get();
            
                if(count($invoice)>0){
                // array_push($res,$invoice);
                    $mikro=New Mikromon();
                    $res.=$mikro->setMikrotik($invoice,$lyn->nama,1);
                
                }
            }
        }
        
        return $res;
    } 


    public function paymentcheck(Request $request)
    {
        $customer = Customer::all();
        $langganan = Langganan::all();
        $layanan = Layanan::all();
        $res = "";
        $offline = [];
        $ftth = [];
        $pppoe = [];
        $hotspot = [];
        $binding = [];

         
        foreach($langganan->where('status','=',1) as $lgg)
        {
                
            $jumlah = 0;
            $first_day = Carbon::create(date("Y"),date("m"), 1, 00,00,00);
            $last_day = Carbon::create(date("Y"),date("m"), 15, 23,59,59);
            
            foreach ($lgg->invoice->where('payment_date','>=', $first_day)->where('payment_date','<=',$last_day)->where('langganan_id','=',$lgg->id) as $invoice){
                $jumlah += $invoice->bayar;
            }
            $tagihan = $lgg->harga+$lgg->harga_pajak;
            if ($jumlah < $lgg->harga+$lgg->harga_pajak){
                // echo "jumlah: ".$jumlah." tagihan: ".($lgg->harga+$lgg->harga_pajak)."\n";
                $lgn = Langganan::with('layanan','invoice','customer')
                ->join('invoice','invoice.langganan_id','=','langganan.id')
                ->where('invoice.payment_date','>=', $first_day)->where('invoice.payment_date','<=',$last_day)
                ->where('langganan.id','=',$lgg->id)
                ->get();
                
                    
                if(count($lgn)>0)
                {
                    // return dd($lgn);
                    $lg = Langganan::select('langganan.id as langganan_id', 'layanan.nama as nama_layanan', 'langganan.layanan_id', 'customer.cust_id','langganan.username')
                        ->distinct()
                        ->join('customer','customer.id','=','langganan.customer_id')
                        ->join('layanan','layanan.id','langganan.layanan_id')
                        ->where('langganan.id','=',$lgg->id)
                        ->orderby('customer.id','ASC')
                        ->get();
                    foreach($lg as $l){
                        if(Str::contains($l->nama_layanan,"FTTH")){
                            array_push($ftth,$l);
                        }else if(Str::contains($l->nama_layanan,"PPPOE")){
                            array_push($pppoe,$l);
                        }else if(Str::contains($l->nama_layanan,"HOTSPOT")){
                            if(Str::contains($l->nama_layanan,"BINDING")){
                                array_push($binding,$l);
                            }else{
                                array_push($hotspot,$l);
                            }
                        }
                    }
                } 
            }
        }
         
        $offline['FTTH']=$ftth;
        $offline['PPPoE']=$pppoe;
        $offline['Hotspot Binding'] = $binding;
        $offline['Hotspot']=$hotspot;
        // Set Offline yang belum lunas
        // $mikroftth=New Mikromon();
        // $res.=$mikroftth->setMikrotik($ftth,"FTTH",0);
        // $mikropppoe=New Mikromon();
        // $res.=$mikropppoe->setMikrotik($pppoe,"PPPOE",0);
        // $mikrobinding=New Mikromon();
        // $res.=$mikrobinding->setMikrotik($binding,"HOTSPOT BINDING",0);
        // $mikrohotspot=New Mikromon();
        // $res.=$mikrohotspot->setMikrotik($hotspot,"HOTSPOT",0);
        
        return response()->json($offline);
    }
}