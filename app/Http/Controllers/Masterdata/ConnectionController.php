<?php

namespace App\Http\Controllers\Masterdata;
// require "../vendor/autoload.php";
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Models\Layanan;
use App\Models\Langganan;
use App\Models\Customer;
use App\Models\Invoice;
use App\Mikromon;
use Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use LaravelCollective\Remote;
use Illuminate\Support\Facades\DB;
use App\RouterosAPI;
use Auth;
class ConnectionController extends Controller
{
	/*
	FTTH disabled yes = online
	PPPOE set profile
	HOTSPOT disabled yes = offline
	BINDING disabled yes = offline
	*/
    public function index()
    {
		$pageConfigs = Helper::getPageConfigs();
		$breadcrumbs = [
		["link" => "/", "name" => __('locale.Home')], ["name" => "Customer"]
		];

		$error="";
		$customer = Customer::all();
		$langganan =array();
		$lgn = DB::table('customer')
		->select('customer.id', 'customer.cust_id', 'customer.no_identitas', 'customer.nama', 'customer.alias', 'customer.alamat', 'customer.hp', 'langganan.id as langganan_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'layanan.profile', 'langganan.harga', 'langganan.harga_pajak', 'langganan.username', 'langganan.password','langganan.ip_address' )
		->join('langganan','customer.id','langganan.customer_id')
		->join('layanan','layanan.id','langganan.layanan_id')
		->orderby('customer.id','ASC')
		->get(['customer.id', 'customer.cust_id']);
	
	  	$list = "isolir-ftth";
		$API = new RouterosAPI();
		$iphost=config('services.mikrotik.host');
		$userhost=config('services.mikrotik.user');
		$passwdhost=config('services.mikrotik.pass');
		
		if ($API->connect($iphost, $userhost, $passwdhost)){
			$ftth = $API->comm("/ip/firewall/address-list/print", array("?list"=>$list));
			foreach ($ftth as $row) {
				if(isset($row['comment'])){		
					$comment = $row['comment'];
					foreach($lgn as $lg){
						if(Str::contains($lg->nama_layanan,"FTTH") && Str::contains($row['comment'],$lg->cust_id)){
							$internet = 1;
							if($row["disabled"] == "false"){
								$internet = 0;
							}
							$arr=[
								'id'=> $lg->id,
								'cust_id'=> $lg->cust_id,
								'no_identitas'=> $lg->no_identitas, 
								'nama'=> $lg->nama, 
								'alias'=> $lg->alias, 
								'alamat'=> $lg->alamat, 
								'hp'=> $lg->hp, 
								'langganan_id'=> $lg->langganan_id, 
								'layanan_id'=> $lg->layanan_id, 
								'nama_layanan'=> $lg->nama_layanan, 
								'profile'=> $lg->profile, 
								'username'=> $lg->username,
								'password'=> $lg->password,
								'ip_address'=> $lg->ip_address,
								'internet' => $internet,
								'comment' => $row['comment'],
							];
							if(!$this->arraySearch($lg->langganan_id,$langganan))
								array_push($langganan,$arr);
						}
					}
				}
			}
			$API->disconnect();
		}else{
			$error .="FTTH,";
		}

		$iphost=config('services.pppoemikrotik.pppoehost');
		$userhost=config('services.pppoemikrotik.pppoeuser');
		$passwdhost=config('services.pppoemikrotik.pppoepass');

		if ($API->connect($iphost, $userhost, $passwdhost)){
			$secret = $API->comm('/ppp/secret/print');
			// $active = $API->comm('/ppp/active/print');
			
			foreach ($secret as $row){
				if(isset($row['comment'])){		
					$comment = $row['comment'];
					foreach($lgn as $lg){
						if(Str::contains($lg->nama_layanan,"PPPOE") && Str::contains($row['comment'],$lg->cust_id)){
							$internet = 1;
							if($row["profile"] == "isolir"){
								$internet = 0;
							}
							$arr=[
								'id'=> $lg->id,
								'cust_id'=> $lg->cust_id,
								'no_identitas'=> $lg->no_identitas, 
								'nama'=> $lg->nama, 
								'alias'=> $lg->alias, 
								'alamat'=> $lg->alamat, 
								'hp'=> $lg->hp, 
								'langganan_id'=> $lg->langganan_id, 
								'layanan_id'=> $lg->layanan_id, 
								'nama_layanan'=> $lg->nama_layanan, 
								'profile'=> $lg->profile, 
								'username'=> $lg->username,
								'password'=> $lg->password,
								'ip_address'=> $lg->ip_address,
								'internet' => $internet,
								'comment' => $row['comment'],
							];
							if(!$this->arraySearch($lg->langganan_id,$langganan))
								array_push($langganan,$arr);
						}
					}
				}
			}

			

			$API->disconnect();
		}else{
			$error .="PPPOE,";
		}

		$iphost=config('services.hotspotbinding.bindinghost');
		$userhost=config('services.hotspotbinding.bindinguser');
		$passwdhost=config('services.hotspotbinding.bindingpass');
		if ($API->connect($iphost, $userhost, $passwdhost)){
			$response = $API->comm("/ip/hotspot/ip-binding/print");
				
			foreach ($response as $row) {	
				foreach($lgn as $lg){   	
					if (Str::contains($lg->nama_layanan,"BINDING") &&  isset($row['comment']) && Str::contains($row['comment'],$lg->cust_id)){
							$internet = 1;
						if($row["disabled"] == "true"){
							$internet = 0;
						}
						$arr=[
							'id'=> $lg->id,
							'cust_id'=> $lg->cust_id,
							'no_identitas'=> $lg->no_identitas, 
							'nama'=> $lg->nama, 
							'alias'=> $lg->alias, 
							'alamat'=> $lg->alamat, 
							'hp'=> $lg->hp, 
							'langganan_id'=> $lg->langganan_id, 
							'layanan_id'=> $lg->layanan_id, 
							'nama_layanan'=> $lg->nama_layanan, 
							'profile'=> $lg->profile, 
							'username'=> $lg->username,
							'password'=> $lg->password,
							'ip_address'=> $lg->ip_address,
							'internet' => $internet,
							'comment' => $row['comment'],
						];
						if(!$this->arraySearch($lg->langganan_id,$langganan))
							array_push($langganan,$arr);
					}
				}
			}
			$API->disconnect();
		}else{
			$error .="Binding,";
		}

		$iphost=config('services.hotspot.hotspothost');
		$userhost=config('services.hotspot.hotspotuser');
		$passwdhost=config('services.hotspot.hotspotpass');
		if ($API->connect($iphost, $userhost, $passwdhost)){	
			$response = $API->comm("/tool/user-manager/user/print");
			  
			foreach ($response as $row) {
				foreach($lgn as $lg){
					if (Str::contains($lg->nama_layanan,"HOTSPOT") && !Str::contains($lg->nama_layanan,"BINDING") && ($lg->username == $row['username'])){
						$internet = 1;
						if($row["disabled"] == "true"){
							$internet = 0;
						}
						$actual_profile="";
						if(isset( $row["actual-profile"])) $actual_profile =  $row["actual-profile"];
						$arr=[
							'id'=> $lg->id,
							'cust_id'=> $lg->cust_id,
							'no_identitas'=> $lg->no_identitas, 
							'nama'=> $lg->nama, 
							'alias'=> $lg->alias, 
							'alamat'=> $lg->alamat, 
							'hp'=> $lg->hp, 
							'langganan_id'=> $lg->langganan_id, 
							'layanan_id'=> $lg->layanan_id, 
							'nama_layanan'=> $lg->nama_layanan, 
							'profile'=> $lg->profile, 
							'username'=> $lg->username,
							'password'=> $lg->password,
							'ip_address'=> $lg->ip_address,
							'internet' => $internet,
							'comment' => $actual_profile,
						];
						if(!$this->arraySearch($lg->langganan_id,$langganan))
							array_push($langganan,$arr);
					}
				}
			}
			$API->disconnect();
		}else{
			$error .="Userman,";
		}
		
		//return response()->json($langganan);
      return view('pages.masterdata.connection.index', compact('pageConfigs', 'breadcrumbs', 'customer', 'langganan','error'));
    }
    function arraySearch($langgananid, $array){
		foreach($array as $key => $val){
			if($val['langganan_id']=== $langgananid){
			return $val;
			}
		}
	return null;
	}
	public static function cekdata($data)
    {
		$input=json_decode($data);
		$res="";

		// cek hotspot username exist
		if(isset($input->username) && $input->username != ""){
			$langganan = DB::table('langganan')
			->select('langganan.id')
			->join('layanan','layanan.id','=','langganan.layanan_id')
			->where('langganan.username','=',$input->username)
			->where('layanan.nama','like','%HOTSPOT%')
			->where('layanan.nama','!=','HOTSPOT BINDING')
			->get();

			if(count($langganan)>0){
				$res="Username sudah terdaftar. Silakan masukkan username lain.";
			}
		}

		return $res;
	}


    public function add()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Customer"]
      ];
	  $customer = Customer::all();
      $layanan = Layanan::all();

      return view('pages.masterdata.customer.tambah', compact('pageConfigs', 'breadcrumbs', 'layanan', 'customer'));
    }
	
    public function edit($id)
    {
		$pageConfigs = Helper::getPageConfigs();
		$breadcrumbs = [
			["link" => "/", "name" => __('locale.Home')], ["name" => "Customer"]
		];
		
		$data = session()->all();
      	$customer = Customer::find($id);
      	$layanan = Layanan::all();
		$langganan = DB::table('langganan')
		->select('langganan.id as langganan_id','langganan.customer_id', 'layanan.id as layid', 'layanan.nama as nama','langganan.harga', 'langganan.pajak', 'langganan.harga_pajak' ,'langganan.status','langganan.username','langganan.password', 'langganan.ip_address')
		->distinct()
		->join('layanan', 'layanan.id', '=', 'langganan.layanan_id')
		->join('customer','customer.id','=','langganan.customer_id')
		->where('langganan.customer_id','=',$id)
		->orderby('langganan.id','ASC')
		->get(); 
	  	
      	return view('pages.masterdata.customer.edit', compact('pageConfigs', 'breadcrumbs', 'layanan','customer', 'langganan'));
    }
    
    public function post(Request $request)
    {
		$customer = new Customer;
		$customer->cust_id = Helper::setCustomerId();
		$customer->no_identitas = $request->no_identitas;
		$customer->nama = $request->nama;
		$customer->alias = $request->alias;
		$customer->alamat = $request->alamat;
		$customer->hp = $request->hp;
		
		$layanan_id=explode(",", $request->layanan_id);
		$status = explode(",", $request->status);
		$harga = explode(",", $request->harga);
		$pajak = explode(",", $request->pajak);
		$harga_pajak = explode(",", $request->harga_pajak);
		$username = explode(",", $request->username);
		$password = explode(",", $request->password);
		$ip_address = explode(",", $request->ip_address);
		$customer->save();
		
		for($x=0; $x<count($layanan_id);$x++){
			$langganan = New Langganan;
			$langganan->id= Helper::setLanggananId()->value;
			$langganan->customer_id = $customer->id;
			$langganan->layanan_id = $layanan_id[$x];
			$langganan->status = 0;
			$langganan->harga = $harga[$x];
			$langganan->pajak = $pajak[$x];
			$langganan->harga_pajak = $harga_pajak[$x];
			$langganan->username = $username[$x];
			$langganan->password = $password[$x];
			$langganan->ip_address = $ip_address[$x];
			$langganan->save();
		}

		return redirect(route('customer.index'))->with('success','Customer has been saved!');
    }

    public function update(Request $request,$customer_id)
    {
	 	$res="success,Customer has ben saved!";
		$customer = Customer::find($customer_id);
		$customer->no_identitas = $request->no_identitas;
		$customer->nama = $request->nama;
		$customer->alias = $request->alias;
		$customer->alamat = $request->alamat;
		$customer->hp = $request->hp;
		
		// UPDATE MIKROTIK
		// Langganan
		$layanan_id=explode(",", $request->layanan_id);
		$langganan_id=explode(",", $request->langganan_id);
		
		//Hapus Langganan dari database
		$subs = DB::table('langganan')
			->select('id')
			->whereNotIn('id',$langganan_id)
			->where('customer_id','=',$customer_id)
			->get();
			// print_r($subs); return;
		foreach ($subs as $sub){
			$s=Langganan::find($sub->id);
			$s->delete();
		}
		
		$harga        = explode(",",$request->harga);
		$pjk          = explode(",",$request->pajak);
		$harga_pjk    = explode(",",$request->harga_pajak);
		$status       = explode(",", $request->status);
		$username     = explode(",", $request->username);
		$oldusername  = explode(",", $request->oldusername);
		$password     = explode(",", $request->password);
		$ip_address   = explode(",", $request->ip_address);
		$nama_layanan = explode(",", $request->nama_layanan);
		
		$occurences = array_count_values($nama_layanan);
		$xbind=0;
		if(isset($occurences['HOTSPOT BINDING'])){
			$xbind=$occurences['HOTSPOT BINDING'];
		} 
		
		$existing = DB::table('langganan')
		->select('id', 'layanan_id')
		->distinct()
		->where('customer_id','=',$customer_id)
		->get();
		
		if($layanan_id[0]!="" && $langganan_id[0]!=""){
			for($i=0;$i<count($langganan_id); $i++){
				$lg = Langganan::find($langganan_id[$i]);
				// print_r($lg);
				$lg->layanan_id = $layanan_id[$i];
				$lg->harga = $harga[$i];
				$lg->pajak = $pjk[$i];
				$lg->harga_pajak = round($harga_pjk[$i]);
				$lg->status = $status[$i];
				$lg->username = $username[$i];
				$lg->password = $password[$i];
				$lg->ip_address = $ip_address[$i];
				$lg->save();
				
				if($username[$i] != '')
				{
					$API = new RouterosAPI();
					$iphost=config('services.hotspot.hotspothost');
					$userhost=config('services.hotspot.hotspotuser');
					$passwdhost=config('services.hotspot.hotspotpass');
					if ($API->connect($iphost, $userhost, $passwdhost)){
						if( Str::contains($nama_layanan[$i],'HOTSPOT') && !Str::contains($nama_layanan[$i],'BINDING')){
							$users = $API->comm("/tool/user-manager/user/print");
							
							foreach($users as $user){
								if($user['username'] == $oldusername[$i]){
									$API->comm("/tool/user-manager/user/set", array(
										".id" =>$user[".id"],
										"numbers" => $oldusername[$i],
										"username" => $username[$i],
										"password" => $password[$i],
									));
								}
							}
						}
					}
				}
			}
			if(count($langganan_id)<count($layanan_id)){
				for($x=count($langganan_id); $x<count($layanan_id);$x++)
				{
					// Cek apakah customer sudah langganan layanan tersebut 
					$lgg = DB::table('langganan')
					->select('id', 'layanan_id')
					->distinct()
					->where('layanan_id','=',$layanan_id[$x])
					->where('customer_id','=',$customer_id)
					->get();
					
					// cek binding
					$binding = DB::table('langganan')
					->select('langganan.id', 'langganan.layanan_id', 'layanan.nama')
					->distinct()
					->join('layanan','langganan.layanan_id','layanan.id')
					->where('layanan.nama','like','%BINDING%')
					->where('customer_id','=',$customer_id)
					->get();
	
					// if(count($lgg)==0 || (count($binding)<$xbind && $nama_layanan[$x]=='HOTSPOT BINDING')){
						 
						$this->addNewLangganan($customer_id,$layanan_id[$x],$harga[$x],$pjk[$x],$harga_pjk[$x],$status[$x],$username[$x],$password[$x],$ip_address[$x],$nama_layanan[$x]);
					// } 
				}
			}
			$res="success,Customer has been saved";
		}elseif($langganan_id[0]==""){
			// echo "sinu"; return;
			for($x=0; $x<count($layanan_id);$x++){
				$this->addNewLangganan($customer_id,$layanan_id[$x],$harga[$x],$pjk[$x],$harga_pjk[$x],$status[$x],$username[$x],$password[$x],$ip_address[$x],$nama_layanan[$x]);
			}
		}else{echo "sine"; return;
			$res="error,Layanan tidak ditemukan";
		}
		$customer->save();
		$arres=explode(",",$res);
		
      	return redirect(route('customer.index'))->with($arres[0],$arres[1]);
    }
	private function addNewLangganan($customer_id, $layanan_id, $harga,$pjk,$harga_pjk,$status,$username,$password,$ip_address,$nama_layanan){
		$lg = new Langganan;
		$lg->id= Helper::setLanggananId()->value;
		$lg->customer_id = $customer_id;
		$lg->layanan_id = $layanan_id;
		$lg->harga = $harga;
		$lg->status = $status;
		$lg->pajak = $pjk;
		$lg->harga_pajak = round($harga_pjk);
		$lg->username = $username;
		$lg->password = $password;
		$lg->ip_address = $ip_address;
		$lg->save();
	}
	public function delete(Request $request)
    {
		$subs = DB::table('langganan')
			->select('id')
			->where('customer_id','=',$request->id)
			->get();
			// print_r($subs); return;
		foreach ($subs as $sub){
			$s=Langganan::find($sub->id);
			$s->delete();
		}
      $customer = Customer::find($request->id);
      $customer->delete();

      return redirect(route('customer.index'))->with('success','Customer has been deleted!');
    }

    
    public function setonline(Request $request)
    {	
		$name = $request->nama_layanan;
		$res="success,Customer has ben saved!";
		$message="";
		
		//return response()->json(["result"=>$request->cust_id]);
		$mikro = new Mikromon();
		$response = $mikro->updateMikrotik($request->id, $request->cust_id, 1, $request->username);
		$res=explode(',',$response)[0];
		$message=explode(',',$response)[1];
		 
		return response()->json(["result"=>$res, "message"=>$message]);
		 
    }
    
	
    public function setoffline(Request $request)
    {
		$res="success,Customer has ben saved!";
		 
		$name = $request->nama_layanan;
		$message="";
		
		$mikro = new Mikromon();
		$response = $mikro->updateMikrotik($request->id, $request->cust_id, 0, $request->username);
		$res=explode(',',$response)[0];
		$message=explode(',',$response)[1];
		 
		return response()->json(["result"=>$res, "message"=>$message]);
		 
    }

}
