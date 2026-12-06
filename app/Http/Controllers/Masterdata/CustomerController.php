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
class CustomerController extends Controller
{
	
    public function index()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Customer"]
      ];

      $customer = Customer::all();

	  $langganan = DB::table('customer')
	  ->select('customer.id', 'customer.cust_id', 'customer.no_identitas', 'customer.nama', 'customer.alias', 'customer.alamat', 'customer.hp', 'langganan.id as langganan_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'langganan.harga', 'langganan.harga_pajak', 'langganan.username','langganan.ip_address', 'langganan.status')
	  ->join('langganan','customer.id','langganan.customer_id')
	  ->join('layanan','layanan.id','langganan.layanan_id')
	  ->orderby('customer.id','ASC')
	  ->get(['customer.id', 'customer.cust_id']);
	
	

      return view('pages.masterdata.customer.index', compact('pageConfigs', 'breadcrumbs', 'customer', 'langganan'));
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
    
    /**
     * Change the individual subscription price without updating old invoices.
     */
    public function updateSpecialPrice(Request $request, $langgananId)
    {
        $data = $request->validate([
            'harga_khusus' => 'required|integer|min:1|max:1000000000',
            'alasan' => 'required|string|min:3|max:255',
        ]);

        $langganan = Langganan::findOrFail($langgananId);
        $oldPrice = (int) $langganan->harga;
        $newPrice = (int) $data['harga_khusus'];

        if ($oldPrice !== $newPrice) {
            DB::transaction(function () use ($langganan, $newPrice) {
                $langganan->harga = $newPrice;
                $langganan->save();
            });
            \\Illuminate\\Support\\Facades\\Log::info('Customer subscription price updated', [
                'langganan_id' => (int) $langganan->id,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'reason' => $data['alasan'],
                'actor_id' => Auth::id(),
            ]);
        }

        return redirect()->route('customer.edit', $langganan->customer_id)
            ->with('success', 'Harga khusus tersimpan. Invoice lama tidak berubah.');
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
		if($res=="success"){
			if($name=="HOTSPOT BINDING"){
				
				$lgg=DB::table('langganan')
				->select('id')
				->where('customer_id','=',$request->customer_id)
				->where('layanan_id',$request->layanan_id)
				->get();
				
				foreach($lgg as $lg){
					$l=Langganan::find($lg->id);
					$l->status = 1;
					$l->save();
				}
			}
			else{
				$layanan = Layanan::find($request->layanan_id);
				$langganan = Langganan::find($request->id);
				$langganan->status = 1;
				$langganan->save();
			}
		}
		return response()->json(["result"=>$res, "message"=>$message]);
		// return redirect(route('customer.index'))->with($res, $message);
    }
    
	
    public function setoffline(Request $request)
    {
		$name = $request->nama_layanan;
		$res="success,Customer has ben saved!";
		$message="";
		
		$mikro = new Mikromon();
		$response = $mikro->updateMikrotik($request->id, $request->cust_id, 0, $request->username);
		$res=explode(',',$response)[0];
		$message=explode(',',$response)[1];
		if($res=="success"){
			if($name=="HOTSPOT BINDING"){
				$lgg=DB::table('langganan')
				->select('id')
				->where('customer_id','=',$request->customer_id)
				->where('layanan_id',$request->layanan_id)
				->get();
				foreach($lgg as $lg){
					$l=Langganan::find($lg->id);
					$l->status = 0;
					$l->save();
				}
			}
			else{
				$layanan = Layanan::find($request->layanan_id);
				$langganan = Langganan::find($request->id);
				$langganan->status = 0;
				$langganan->save();
			}
		}
		return response()->json(["result"=>$res, "message"=>$message]);
		//return redirect(route('customer.index'))->with($res, $message);
      	// return redirect(route('customer.index'))->with('success', 'Customer has been disabled!');
    }

}
