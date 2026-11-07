<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Models\Langganan;
use App\Models\Layanan;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use laravelcollective\remote;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\RouterosAPI;

class UpdateIpAddress extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ipaddress:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get client ip address from mikrotik then update the database';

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
      // FTTH
      $ftth = New RouterosAPI();
      $iphost=config('services.mikrotik.host');
      $userhost=config('services.mikrotik.user');
      $passwdhost=config('services.mikrotik.pass');
      if($ftth->connect($iphost, $userhost, $passwdhost)){
        $response = $ftth->comm("/ip/firewall/address-list/print", array("?list"=>'isolir-ftth'));
        $cust_ftth = DB::table('customer')
        ->select('langganan.id as langganan_id','customer.cust_id','langganan.ip_address')
        ->join('langganan', 'langganan.customer_id','customer.id')
        ->join('layanan', 'langganan.layanan_id','layanan.id')
        ->where('layanan.nama','=','FTTH')
        ->get();
        // return dd($cust_ftth);
        foreach($cust_ftth as $cust){
          $cftth = Langganan::find($cust->langganan_id);
          $cftth->ip_address=null;
          $cftth->save();
          foreach($response as $row){
            if(Str::contains($row['comment'],$cust->cust_id)){
              echo "FTTH => ".$cust->cust_id. " ". $row['address']."\n";
              $client = Langganan::find($cust->langganan_id);
              $client->ip_address=$row['address'];
              $client->save();
            }
          }
        }
      }
      $ftth->disconnect();

      // PPPOE
      $pppoe = New RouterosAPI();
      $iphost=config('services.pppoemikrotik.pppoehost');
      $userhost=config('services.pppoemikrotik.pppoeuser');
      $passwdhost=config('services.pppoemikrotik.pppoepass');
      if($pppoe->connect($iphost, $userhost, $passwdhost)){
        $response = $pppoe->comm("/ppp/active/print");
        $cust_pppoe = DB::table('customer')
        ->select('langganan.id as langganan_id','customer.cust_id','langganan.ip_address','layanan.nama')
        ->join('langganan', 'langganan.customer_id','customer.id')
        ->join('layanan', 'langganan.layanan_id','layanan.id')
        ->where('layanan.nama','like','%PPPOE%')
        ->get();
        foreach($cust_pppoe as $cust){
          $cpppoe = Langganan::find($cust->langganan_id);
          $cpppoe->ip_address=null;
          $cpppoe->save();
          foreach($response as $row){
            if(Str::contains($row['comment'],$cust->cust_id)){
              echo "PPPOE => ".$cust->cust_id. " ". $row['address']."\n";
              $client = Langganan::find($cust->langganan_id);
              $client->ip_address=$row['address'];
              $client->save();
            }
          }
        }
      }
    }
}
