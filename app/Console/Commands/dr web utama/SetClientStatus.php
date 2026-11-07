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
		$client = new Client([
			'host' => config('services.mikrotik.host'),
			'user' => config('services.mikrotik.user'),
			'pass' => config('services.mikrotik.pass'),
		]); 
		$list = 'isolir-ftth';
			//Enable all FTTH client 
		$this->disableftth($list,'no', null);
		
		
		//Set disable all of ftth client that pay before 6th
		DB::table('customer')
		->where('nama_layanan','like','%FTTH%')
		->update(['status' => 0]);
		
		$query = (new Query('/ip/firewall/address-list/print'))->where('list',$list);
			$response = $client->query($query)->read();
		$customer = DB::table('customer')
			->select('customer.id','customer.cust_id')
			->distinct()
			->join('invoice', 'invoice.customer_id', '=', 'customer.id')
			->where('customer.nama_layanan','LIKE',"%FTTH%")
			->whereYear('invoice.payment_date','=',date("Y"))
			->whereMonth('invoice.payment_date','=',date("m"))
			->whereDay('invoice.payment_date','<',6)
			->groupBy(['customer.cust_id'])
			->get(); 
		

		$i =1;
		foreach($customer as $cust){
			
			foreach ($response as $row){
				$comment = $row['comment'];  	
				if (Str::contains($comment,$cust->cust_id)){
					echo $i." > ".$cust->cust_id."\n";
					$this->disableftth($list,'yes', $row['.id']);
					$customer = Customer::find($cust->id);
					$customer->status = 1;
					$customer->save();
					$i+=1;
				}		
				
			}
				
		}
		echo "total = ".$i."\n";    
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
