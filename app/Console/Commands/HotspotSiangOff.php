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

class HotspotSiangOff extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hotspotsiangoff:offline';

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
      $langganan = Langganan::select('langganan.id as langganan_id', 'langganan.username', 'langganan.customer_id', 'customer.nama as nama_customer', 'customer.alias', 'customer.cust_id', 'layanan.nama as nama_layanan', 'langganan.status')
        ->join('customer','customer.id','=','langganan.customer_id')
        ->join('layanan','layanan.id','=','langganan.layanan_id')
        ->where('layanan.nama', 'like', '%SIANG%') 
        ->where('langganan.status', '=', 1)
        ->orderby('customer.id','ASC')
        ->groupby('langganan.id')
        ->get();

      foreach($langganan as $row){
        $mikro=New Mikromon();
        $mikro->updateMikrotik($row->langganan_id,$row->cust_id,0,$row->username);
        echo $row->cust_id." ".$row->nama_customer." ".$row->alias." Offline \n";
      }
		
    }
}
