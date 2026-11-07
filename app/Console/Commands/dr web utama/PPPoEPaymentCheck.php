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

class PPPoEPaymentCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pppoepayment:check';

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
			'host' => config('services.pppoemikrotik.pppoehost'),
			'user' => config('services.pppoemikrotik.pppoeuser'),
			'pass' => config('services.pppoemikrotik.pppoepass'),
		]);    		
		
		$customer = DB::table('invoice')
			->selectRaw('customer.id, customer.cust_id, customer.id,invoice.harga, invoice.bayar , customer.nama_layanan')
			->distinct()
			->join('customer', 'invoice.customer_id', '=', 'customer.id')
			->whereRaw('customer.nama_layanan','LIKE','%PPPOE%')
			->whereRaw('invoice.bayar < invoice.harga')
			->whereYear('invoice.payment_date','=',date("Y"))
			->whereMonth('invoice.payment_date','=',date("m"))
			->whereDay('invoice.payment_date','<',16)
			->groupBy(['customer.id'])
			->orderBy('invoice.customer_id', 'desc')
			->get(); 
		$query = (new Query('/ppp/secret/print'));
		$secret = $client->query($query)->read();	
		$last_id = 0;
		$bayar=0;
		$total = 0;
		foreach($customer as $cust){
			foreach ($secret as $row){
				$comment = $row['comment'];    	
				if (Str::contains($comment,$cust->cust_id)){
					if ($last_id == $cust->id){
						if ($bayar < $cust->harga){
							$bayar = $bayar + $cust->bayar;
							$total = $bayar+$cust->bayar;
						}else
						{
							$total = $bayar+$cust->bayar;
							switch ($cust->nama_layanan){
								case Str::contains($cust->nama_layanan,"10mbps"):
									$this->setprofile('profile-10mbps', $row['.id'], $cust->cust_id);
									$customer = Customer::find($cust->id);
									$customer->status = 1;
									$customer->save();
									break;
								case Str::contains($cust->nama_layanan,"15mbps"): 
									$this->setprofile('profile-15mbps', $row['.id'], $cust->cust_id);
									$customer = Customer::find($cust->id);
									$customer->status = 1;
									$customer->save();
									break;
								case Str::contains($cust->nama_layanan,"20mbps"):
									$this->setprofile('profile-20mbps', $row['.id'], $cust->cust_id);
									$customer = Customer::find($cust->id);
									$customer->status = 1;
									$customer->save();
									break;
								case Str::contains($cust->nama_layanan,"25mbps"):
									$this->setprofile('profile-25mbps', $row['.id'], $cust->cust_id);
									$customer = Customer::find($cust->id);
									$customer->status = 1;
									$customer->save();
									break;
								case Str::contains($cust->nama_layanan,"30mbps"):
									$this->setprofile('profile-30mbps', $row['.id'], $cust->cust_id);
									$customer = Customer::find($cust->id);
									$customer->status = 1;
									$customer->save();
									break;
								default:
									$this->setprofile('isolir', $row['.id'], $cust->cust_id);
									$customer = Customer::find($cust->id);
									$customer->status = 0;
									$customer->save();
							
							}						
							
							$bayar = 0;							
						}
						
					}else{
						$this->setprofile('isolir', $row['.id'], $cust->cust_id);
						$customer = Customer::find($cust->id);
						$customer->status = 0;
							$customer->save();
					}			
					$last_id=$cust->id;
				}		
					
			}
		}			
	
	  
    }


    public function setprofile($profilename,$id, $cust_id){
		$client = new Client([
     		'host' => config('services.pppoemikrotik.pppoehost'),
			'user' => config('services.pppoemikrotik.pppoeuser'),
       		'pass' => config('services.pppoemikrotik.pppoepass'),
    	]);    

    	// Create "where" Query object for RouterOS
    	$query = (new Query('/ppp/secret/print'));
     	$secret = $client->query($query)->read();
	
		if(is_null($id)){	 
			foreach($secret as $sc){ 
				
				$query = new Query('/ppp/secret/set');
				$query->equal('profile', $profilename);
				$query->equal('.id', $sc['.id']);			 		
				$result = $client->query($query)->read();
				
				$qActive = (new Query('/ppp/active/print'));
					$active = $client->query($qActive)->read();

				foreach($active as $ac){
					//echo $cust_id." ".$profilename." ".$ac['.id']. "\n";

					$activeQ = new Query('/ppp/active/remove');
					$activeQ->equal('.id', $ac['.id']); 
					$activeR = $client->query($activeQ)->read();
					
				}

				
			}
		}else{
			$query = new Query('/ppp/secret/set');
							
			$query->equal('profile', $profilename);
			$query->equal('.id', $id);			 		
			$result = $client->query($query)->read();
			//print_r($result);
			$qActive = (new Query('/ppp/active/print'));
				$active = $client->query($qActive)->read();
			foreach($active as $ac){
				
				if (Str::contains($ac['comment'],$cust_id)){
					echo $ac['comment']." = ".$cust_id." ".$ac['.id']." \n";
					$activeQ = new Query('/ppp/active/remove');
					$activeQ->equal('.id', $ac['.id']); 
					$activeR = $client->query($activeQ)->read();
				}
			}
		}
    }
}
