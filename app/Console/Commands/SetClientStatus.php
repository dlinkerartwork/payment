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

class SetClientStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'setstatus:cron';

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
      // Never execute the bulk router enable/disable routine from isolated tests.
      if (app()->environment('local')
          && DB::connection()->getDatabaseName() === 'payment_test') {
        $this->warn('setstatus:cron diblokir pada payment_test: tidak ada perubahan MikroTik.');
        return 1;
      }

      $layanan = Layanan::get();
        $res = "";
        foreach ($layanan as $lyn){

            $langganan = Langganan::select('langganan.id as langganan_id', 'layanan.nama as nama_layanan', 'langganan.layanan_id', 'customer.cust_id','langganan.username')
            ->distinct()
            ->join('customer','customer.id','=','langganan.customer_id')
            ->join('layanan','layanan.id','langganan.layanan_id')
            // NON AKTIF is exempt from monthly charges and any router changes.
            ->whereRaw("UPPER(TRIM(customer.nama)) <> 'NON AKTIF'")
            ->where('langganan.layanan_id','=',$lyn->id)
            ->orderby('customer.id','ASC')
            ->groupby('langganan_id')
            ->get();
            
            $mikro=New Mikromon();
            $res.=$mikro->setMikrotik($langganan,$lyn->nama,0);
            
        }

        // Mulai Set Online yang sudah bayar
        $start_date = Carbon::create(date("Y"),date("m"), 1, 00,00,00);
        $finish_date = Carbon::create(date("Y"),date("m"), 5, 23,59,59);
        foreach ($layanan as $lyn){
            $invoice = Invoice::select('langganan.layanan_id','invoice.customer_id','invoice.langganan_id as langganan_id','customer.cust_id','langganan.username','layanan.nama as nama_layanan')
            ->join('customer','customer.id','=','invoice.customer_id')
            ->join('langganan','langganan.id','=','invoice.langganan_id')
            ->join('layanan','layanan.id','=','langganan.layanan_id')
            ->whereRaw("UPPER(TRIM(customer.nama)) <> 'NON AKTIF'")
            ->where('langganan.layanan_id','=',$lyn->id)
            ->where('invoice.payment_date', '>=',$start_date)
            ->where('invoice.payment_date', '<=',$finish_date)
            ->get();
        
            if(count($invoice)>0){
                $mikro=New Mikromon();
                $res.=$mikro->setMikrotik($invoice,$lyn->nama,1);
            
            }
        }
        echo $res;
    }
}
