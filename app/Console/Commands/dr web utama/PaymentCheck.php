<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Layanan;
use App\RouterosAPI;
use App\Client;
use App\Query;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use laravelcollective\remote;
use Illuminate\Support\Facades\DB;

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
	$client = new Client([
		'host' => config('services.mikrotik.host'),
		'user' => config('services.mikrotik.user'),
		'pass' => config('services.mikrotik.pass'),
	]); 
	$list = 'isolir-ftth';
    		
	//Set disable all of ftth client that pay before 6th
	$query = (new Query('/ip/firewall/address-list/print'))->where('list',$list);
	$response = $client->query($query)->read();
	$customer = DB::table('invoice')
		->selectRaw('customer.cust_id, customer.id,invoice.harga, invoice.bayar , customer.nama_layanan, invoice.payment_date')
		->distinct()
		->join('customer', 'invoice.customer_id', '=', 'customer.id')
		->whereRaw('customer.nama_layanan','LIKE','%FTTH%')
		->whereRaw('invoice.bayar < invoice.harga')
		->whereYear('invoice.payment_date','=',date("Y"))
		->whereMonth('invoice.payment_date','=',date("m"))
		->whereDay('invoice.payment_date','<',16)
		->groupBy(['customer.cust_id'])
		->orderBy('invoice.customer_id', 'desc')
		->get(); 
	
	
 	$i =1;
	$last_id = 0;
	$bayar=0;
	foreach($customer as $cust){
		$i =1;
		foreach ($response as $row){
			//$id=$row['.id'];
			
			$comment = $row['comment'];    	
			if (Str::contains($comment,$cust->cust_id)){
			       if ($last_id == $cust->id){
					if ($bayar >= $cust->harga){
						$total = $bayar+$cust->bayar;
						// echo "total ".$total. "\n";
						$bayar = 0;
					}else
					{
						$total = $bayar+$cust->bayar. "\n";
						echo "disable ". $cust->cust_id." ".$cust->harga." ".$cust->bayar." total ". $total ."\n";
						$this->disableftth($list,'yes', $row['.id']);
						$customer = Customer::find($cust->id);
						$customer->status = 1;
      						$customer->save();
						//echo $cust->cust_id." - disabled \n";
						//echo "sini enable ". $cust->id." ".$cust->harga." ".$cust->bayar."\n";
						$bayar = $bayar + $cust->bayar;
					}

					
				}
				else{
					$this->disableftth($list,'no', $row['.id']);
					$customer = Customer::find($cust->id);
					$customer->status = 0;
      					$customer->save();
					echo $cust->cust_id." - disabled = no \n";
					$i+=1;
					
				}
				$last_id=$cust->id;
			}		
				
		}
	}			
	
	  
    }


    public function disableftth($name,$disable,$id){
	$client = new Client([
     		'host' => config('services.mikrotik.host'),
		'user' => config('services.mikrotik.user'),
       		'pass' => config('services.mikrotik.pass'),
    	]);    

    	// Create "where" Query object for RouterOS
    	$query = (new Query('/ip/firewall/address-list/print'))->where('list',$name);
     	// Send query and read response from RouterOS
     	$response = $client->query($query)->read();
	
	if(is_null($id)){	 
   		foreach($response as $cl){ 
			$query = new Query('/ip/firewall/address-list/set');
			$query->equal('disabled', $disable);
			$query->equal('.id', $cl['.id']);			 		
			$result = $client->query($query)->read();
   		}
	}else{
		$query = new Query('/ip/firewall/address-list/set');
			$query->equal('disabled', $disable);
			$query->equal('.id', $id);			 		
			$result = $client->query($query)->read();
	}
    }
}
