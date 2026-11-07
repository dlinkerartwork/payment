<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Langganan;
use App\Models\Layanan;
use App\Mikromon;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use laravelcollective\remote;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PaymentCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payment:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {		
        $customer = Customer::all();
        $langganan = Langganan::all();
        $layanan = Layanan::all();
        $res = "";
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
            
        // Set Offline yang belum lunas
        $mikroftth=New Mikromon();
        $res.=$mikroftth->setMikrotik($ftth,"FTTH",0);
        $mikropppoe=New Mikromon();
        $res.=$mikropppoe->setMikrotik($pppoe,"PPPOE",0);
        $mikrobinding=New Mikromon();
        $res.=$mikrobinding->setMikrotik($binding,"HOTSPOT BINDING",0);
        $mikrohotspot=New Mikromon();
        $res.=$mikrohotspot->setMikrotik($hotspot,"HOTSPOT",0);
        
        echo $res;
    }
}
