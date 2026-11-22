<?php

namespace App;

use Illuminate\Http\Request;
use App\Models\Langganan;
use App\Models\Customer;
use App\Models\Layanan;
use MikroTik;
use Illuminate\Support\Str;
use App\Support\RouterCustomerMatcher;
use App\Support\RouterStatusCommitter;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RouterOS\Client;
use RouterOS\Config;
use RouterOS\Query;

class Mikromon
{
	public function getIpAddressList(){
		$iphost=config('services.mikrotik.host');
		$userhost=config('services.mikrotik.user');
		$passwdhost=config('services.mikrotik.pass');
		$data = MikroTik::firewallAddressList('isolir-ftth');
		
        return $data;
	}
    /**
     * Local status changes only after router operation is acknowledged.
     * Called by cron paths; --apply is still hard-blocked in command layer.
     */
    protected function applyStatusAfterRouter($subscriptionId, $status, callable $routerWrite, callable $readBack = null)
    {
        // Reject invalid targets before issuing any RouterOS write.
        if (!(is_int($subscriptionId) || is_string($subscriptionId))
            || preg_match('/^[1-9][0-9]*$/D', (string) $subscriptionId) !== 1
            || (string) (int) $subscriptionId !== (string) $subscriptionId
            || !in_array((string) $status, ['0', '1'], true)
            || !DB::table('langganan')->where('id', (int) $subscriptionId)->exists()) {
            return false;
        }

        return RouterStatusCommitter::commit($routerWrite, function () use ($subscriptionId, $status) {
            DB::table('langganan')->where('id', (int) $subscriptionId)
                ->update(['status' => (int) $status]);
            // A zero-row update can mean the status was already correct.
            // Confirm the row exists and its final state, not affected rows.
            $actual = DB::table('langganan')->where('id', (int) $subscriptionId)
                ->value('status');
            return $actual !== null && (int) $actual === (int) $status;
        }, $readBack);
    }

	public function setMikrotik($arrLgn,$nama_lyn,$status,$returnVerified = false){
		$verified = false;
		$info="";
		$res="";
		if(Str::contains($nama_lyn, 'FTTH')){
			 
			 
			$response = MikroTik::firewallAddressList('isolir-ftth');
			 
			$res="";
 
			if($status==1){
				$stt="yes";
				$info = "Online";
			}else{
				$stt="no";
				$info = "Offline";
			}
			 
			
			foreach ($response as $row) {
				if(isset($row['comment'])){		
					$comment = $row['comment'];
					foreach($arrLgn as $lgn){
			 
						if (isset($row['.id']) && RouterCustomerMatcher::matches($comment, $lgn->cust_id)
							&& RouterCustomerMatcher::uniqueEntryId($response, $lgn->cust_id) === (string) $row['.id']){
							$id=$row['.id'];
							$ok = $this->applyStatusAfterRouter($lgn->langganan_id, $status,
								function () use ($id, $stt) {
									return MikroTik::setAddressList($id, ['disabled' => $stt]) === true;
								},
								function () use ($id, $stt, $lgn) {
									$latest = MikroTik::firewallAddressList('isolir-ftth');
									return RouterCustomerMatcher::uniqueEntryId($latest, $lgn->cust_id) === (string) $id
										&& RouterStatusCommitter::entryHasValue($latest, $id, 'disabled', $stt);
								});
							if ($ok) {
							$verified = true;
								$res .= $lgn->cust_id." ".$lgn->nama_layanan." ".$info."\n";
							}
							
							
						} 	 
					}
				}
			}
			 
			 
		}else if(Str::contains($nama_lyn,'PPPOE')){
			 
			$iphost=config('services.pppoemikrotik.pppoehost');
			$userhost=config('services.pppoemikrotik.pppoeuser');
			$passwdhost=config('services.pppoemikrotik.pppoepass');
			
			$config =(new Config())
				->set('host', $iphost) 
				->set('user', $userhost)
				->set('pass', $passwdhost);

			$client = new Client($config); 
			$qsecret =new Query('/ppp/secret/print');
			$qactive =new Query('/ppp/active/print');
			 
			$secret = $client->query($qsecret)->read();
			usleep(200000);
			$active = $client->query($qactive)->read();
			usleep(20000);
				
			$profile="";
			foreach($arrLgn as $lgn){
				foreach ($secret as $sc) {
					$layanan = Layanan::find($lgn->layanan_id);
											
					if($layanan->profile=="" || $status==0){
						$profile="isolir";
						$info = "Offline";
					}
					else{
						$profile=$layanan->profile;
						$info="Online";
					}
					if(isset($sc['comment'], $sc['.id']) && RouterCustomerMatcher::matches($sc['comment'], $lgn->cust_id)
						&& RouterCustomerMatcher::uniqueEntryId($secret, $lgn->cust_id) === (string) $sc['.id']){	
						 
						$query = (new Query('/ppp/secret/set'))
							->equal('.id',  $sc['.id'])
							->equal('profile', $profile);
						$ok = $this->applyStatusAfterRouter($lgn->langganan_id, $status,
							function () use ($client, $query, $active, $lgn) {
								if (!RouterStatusCommitter::routerOsAcknowledged($client->query($query)->read())) {
									return false;
								}
								foreach ($active as $ac) {
									if (isset($ac['comment'], $ac['.id'])
										&& RouterCustomerMatcher::matches($ac['comment'], $lgn->cust_id)) {
										$remove = (new Query('/ppp/active/remove'))->equal('.id', $ac['.id']);
										if (!RouterStatusCommitter::routerOsAcknowledged($client->query($remove)->read())) {
											return false;
										}
									}
								}
								return true;
							},
							function () use ($client, $sc, $profile, $lgn) {
								$latest = $client->query(new Query('/ppp/secret/print'))->read();
								return RouterCustomerMatcher::uniqueEntryId($latest, $lgn->cust_id) === (string) $sc['.id']
									&& RouterStatusCommitter::entryHasValue(
										$latest, $sc['.id'], 'profile', $profile
									);
							});
						if ($ok) {
							$verified = true;
							$res .= $lgn->cust_id." PPPOE Profil=".$profile." ".$info."\n";
						}
					} 
				}
			}
				
			 
			
		}else if(Str::contains($nama_lyn,"HOTSPOT")){
			if($status==1){
				$stt="no";
				$info = "Online";
			}
			else{
				$stt="yes";
				$info = "Offline";
			}
			
			// HOTSPOT BINDING
			if(Str::contains($nama_lyn,'BINDING')){
				$iphost=config('services.hotspotbinding.bindinghost');
				$userhost=config('services.hotspotbinding.bindinguser');
				$passwdhost=config('services.hotspotbinding.bindingpass');
				
				$config =(new Config())
				->set('host', $iphost) 
				->set('user', $userhost)
				->set('pass', $passwdhost);
 
				$client = new Client($config); 
				$query =new Query('/ip/hotspot/ip-binding/print');
				$response = $client->query($query)->read(); 
				usleep(20000);
				foreach ($response as $row) {	
					foreach($arrLgn as $lgn){   	
						if (isset($row['comment'], $row['.id']) && RouterCustomerMatcher::matches($row['comment'], $lgn->cust_id)
							&& RouterCustomerMatcher::uniqueEntryId($response, $lgn->cust_id) === (string) $row['.id']){
							$id=$row['.id'];
							$q = (new Query('/ip/hotspot/ip-binding/set'))
									->equal('.id',  $id)
									->equal('disabled',  $stt);
							$ok = $this->applyStatusAfterRouter($lgn->langganan_id, $status,
								function () use ($client, $q) {
									return RouterStatusCommitter::routerOsAcknowledged($client->query($q)->read());
								},
								function () use ($client, $id, $stt, $lgn) {
									$latest = $client->query(new Query('/ip/hotspot/ip-binding/print'))->read();
									return RouterCustomerMatcher::uniqueEntryId($latest, $lgn->cust_id) === (string) $id
										&& RouterStatusCommitter::entryHasValue($latest, $id, 'disabled', $stt);
								});
							if ($ok) {
							$verified = true;
								$res .= $lgn->cust_id." ".$lgn->nama_layanan." ".$info."\n";
							}
						}
					}
				}
				 
				 
			}
			else{
			// HOTSPOT BIASA Lewat Userman
				$iphost=config('services.hotspot.hotspothost');
				$userhost=config('services.hotspot.hotspotuser');
				$passwdhost=config('services.hotspot.hotspotpass');
				$config =(new Config())
				->set('host', $iphost) 
				->set('user', $userhost)
				->set('pass', $passwdhost);
 
				$client = new Client($config); 
				 	
				foreach($arrLgn as $lgn){
					if(isset($lgn->username) && trim((string) $lgn->username) !== ''
						&& DB::table('langganan')->where('username', $lgn->username)->count() === 1){
						$q = (new Query('/tool/user-manager/user/set'))
									->equal('numbers',  $lgn->username)
									->equal('disabled',  $stt);
						$ok = $this->applyStatusAfterRouter($lgn->langganan_id, $status,
							function () use ($client, $q) {
								return RouterStatusCommitter::routerOsAcknowledged($client->query($q)->read());
							},
							function () use ($client, $lgn, $stt) {
								$latest = $client->query(new Query('/tool/user-manager/user/print'))->read();
								return RouterStatusCommitter::usernameHasDisabled($latest, $lgn->username, $stt);
							});
						if ($ok) {
							$verified = true;
							$res .= $lgn->cust_id." ".$lgn->nama_layanan." ".$info."\n";
						}
					}
				}
					 
				 
			}
		}

		return $returnVerified ? $verified : $res;
	}

  	public function updateMikrotik($lgn_id, $cust_id, $status, $username){
		$lgn = Langganan::find($lgn_id);
		$res="success,Customer has ben saved!";
    	$stt="";
		$list = "isolir-ftth";
		$layanan = Layanan::find($lgn->layanan_id);
		if(Str::contains($layanan->nama, 'FTTH')){
			if($status==1){
				$stt="yes";
				$info = "Online";
			}else{
				$stt="no";
				$info = "Offline";
			}
			
		 
			$rows = MikroTik::firewallAddressList('isolir-ftth');
			$entryId = RouterCustomerMatcher::uniqueEntryId($rows, $cust_id);
			if ($entryId === null) {
				return "error,Customer router entry missing or ambiguous!";
			}
			MikroTik::setAddressList($entryId, ['disabled' => $stt]);
			$res = "success,Customer has been saved!";
			 
		}else if(Str::contains($layanan->nama,'PPPOE')){
			 
			$iphost=config('services.pppoemikrotik.pppoehost');
			$userhost=config('services.pppoemikrotik.pppoeuser');
			$passwdhost=config('services.pppoemikrotik.pppoepass');
		
			$config =(new Config())
				->set('host', $iphost) 
				->set('user', $userhost)
				->set('pass', $passwdhost);
			
			$client = new Client($config); 
			$qsecret =new Query('/ppp/secret/print');
			$qactive =new Query('/ppp/active/print');
			 
			$secret =$client->query($qsecret)->read();
			usleep(20000);
			$active = $client->query($qactive)->read();
			usleep(20000);
			
			$profile="";
			$matchedPppoe = false;
			foreach ($secret as $sc) {
				
				if($layanan->profile=="" || $status==0){
					$profile="isolir";
				}
				else{
					$profile=$layanan->profile;
				}
				if(isset($sc['comment'], $sc['.id']) && RouterCustomerMatcher::matches($sc['comment'], $cust_id)
				&& RouterCustomerMatcher::uniqueEntryId($secret, $cust_id) === (string) $sc['.id']){	 
					$qsetsecret = (new Query('/ppp/secret/set'))
							->equal('.id', $sc['.id'])
							->equal('profile',$profile);
					$client->query($qsetsecret)->read();
					usleep(20000);
					foreach($active as $ac){
						if (isset($ac['comment'], $ac['.id'])&& RouterCustomerMatcher::matches($ac['comment'], $cust_id)){
							$qremactive = (new Query('/ppp/active/remove'))
							->equal('.id', $ac['.id']) ;
							$client->query($qremactive)->read();
							usleep(20000); 
						}
					} 
					$matchedPppoe = true;
				}
			}
			$res = $matchedPppoe
				? "success,Customer has been saved!"
				: "error,PPPoE router entry missing or ambiguous!";
			 
			
		}else if(Str::contains($layanan->nama,"HOTSPOT")){
			$status==1?$stt="no":$stt="yes";
			
			if(Str::contains($layanan->nama,'BINDING')){
				 
				$iphost=config('services.hotspotbinding.bindinghost');
				$userhost=config('services.hotspotbinding.bindinguser');
				$passwdhost=config('services.hotspotbinding.bindingpass');
				$config =(new Config())
				->set('host', $iphost) 
				->set('user', $userhost)
				->set('pass', $passwdhost);
				 
				$client = new Client($config); 
				$query = new Query('/ip/hotspot/ip-binding/print');
				$response = $client->query($query)->read();
				usleep(20000);
				$matchedBinding = false;
				foreach ($response as $row) {	
					if (isset($row['comment'], $row['.id']) && RouterCustomerMatcher::matches($row['comment'], $cust_id)
						&& RouterCustomerMatcher::uniqueEntryId($response, $cust_id) === (string) $row['.id']){
						$id=$row['.id'];
						$query = (new Query('/ip/hotspot/ip-binding/set'))
							->equal('.id', $id)
							->equal('disabled', $stt);
 
						$client->query($query)->read();
						usleep(20000);
						$matchedBinding = true;
					}
				}
				$res = $matchedBinding
					? "success,Customer has been saved!"
					: "error,Hotspot binding entry missing or ambiguous!";
				
			}
			else{
				// HOTSPOT User Manager: reject missing or duplicate usernames.
				if (!isset($username) || trim((string) $username) === ''
					|| DB::table('langganan')->where('username', $username)->count() !== 1) {
					return "error,Username kosong atau dipakai beberapa langganan!";
				}
				$iphost=config('services.hotspot.hotspothost');
				$userhost=config('services.hotspot.hotspotuser');
				$passwdhost=config('services.hotspot.hotspotpass');
				$config = (new Config())
					->set('host', $iphost)
					->set('user', $userhost)
					->set('pass', $passwdhost);
				$client = new Client($config);
				$query = (new Query('/tool/user-manager/user/set'))
					->equal('numbers', $username)
					->equal('disabled', $stt);
				$client->query($query)->read();
				usleep(20000);
				$res = "success,Customer has been saved!";
			}
		}

		return $res;
	}

	public function usermanImportData(){
		 
		$iphost=config('services.hotspot.hotspothost');
		$userhost=config('services.hotspot.hotspotuser');
		$passwdhost=config('services.hotspot.hotspotpass');
		$config =(new Config())
		->set('host', $iphost) 
		->set('user', $userhost)
		->set('pass', $passwdhost);
			
		$client = new Client($config); 

		$query = new Query('/tool/user-manager/user/print');
		$users = $client->query($query)->read();
		
		return $users;
	}

	public function updateClientsStatus()
	{
		// PPPOE
		// $iphost=config('services.pppoemikrotik.pppoehost');
		// $userhost=config('services.pppoemikrotik.pppoeuser');
		// $passwdhost=config('services.pppoemikrotik.pppoepass');
		// $API = new RouterosAPI();
		// if ($API->connect($iphost, $userhost, $passwdhost)){
		// 	$langganan = DB::table('customer')
		// 	->select('customer.id', 'customer.cust_id', 'customer.no_identitas', 'customer.nama', 'customer.alias', 'customer.alamat', 'customer.hp', 'langganan.id as langganan_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'langganan.harga', 'langganan.harga_pajak', 'langganan.username', 'langganan.status')
		// 	->join('langganan','customer.id','langganan.customer_id')
		// 	->join('layanan','layanan.id','langganan.layanan_id')
		// 	->where('layanan.nama','like','%PPPOE%')
		// 	->orderby('customer.id','ASC')
		// 	->get(['customer.id', 'customer.cust_id']);

		// 	$response = $API->comm("/ppp/secret/print");
		// 	$res=$response;
		// 	foreach ($response as $row) {
		// 		if(isset($row['comment'])){		
		// 			$comment = $row['comment'];    
		// 			foreach ($langganan as $lgn){	
		// 				if (Str::contains($comment,$lgn->cust_id)){
		// 					$id=$row['.id'];
		// 					$res.= $lgn->cust_id." ".$row['profile'];
		// 					if($row['profile']!='isolir'){
		// 						$res.= $lgn->cust_id." ".$row['disabled'];
		// 						$lgg= Langganan::find($lgn->langganan_id);
		// 						$res.= " ".$lgg->status."<br/>";
		// 						$lgg->status = 1;
		// 						$lgg->save();
		// 					}
		// 				} 	 
		// 			}
		// 		}
		// 	}
		// 	$API->disconnect();
		// 	return $res;
		// }

		// HOTSPOT
		 
		$iphost=config('services.hotspot.hotspothost');
		$userhost=config('services.hotspot.hotspotuser');
		$passwdhost=config('services.hotspot.hotspotpass');
		$config =(new Config())
		->set('host', $iphost) 
		->set('user', $userhost)
		->set('pass', $passwdhost);
			
		$client = new Client($config); 
		$hotspot=[];
		$binding=[];
		 
		$langganan = DB::table('customer')
		->select('customer.id', 'customer.cust_id', 'customer.nama',  'langganan.id as langganan_id', 'langganan.layanan_id', 'layanan.nama as nama_layanan', 'langganan.username', 'langganan.status')
		->distinct()
		->join('langganan','customer.id','langganan.customer_id')
		->join('layanan','layanan.id','langganan.layanan_id')
		->where('layanan.id','=',19)
		->orderby('customer.id','ASC')
		->groupby('customer.id')
		->get(['customer.id', 'customer.cust_id']);
		$qbinding = new Query('/ip/hotspot/ip-binding/print');
		$binding = $client->query($qbinding)->read();
		usleep(20000);
		$qhotspot = new Query('/tool/user-manager/user/print');
		$hotspot = $client->query($qhotspot)->read(); 
		usleep(20000);
		foreach ($langganan as $lgn){
			if(Str::contains($lgn->nama_layanan,'BINDING')){
				foreach ($binding as $row) {	
							
					if (isset($row['comment']) && Str::contains($row['comment'],$lgn->cust_id)){
						if($row["disabled"] == "true"){
							echo " ".$row["comment"]." ".$row["disabled"]."<br/>";
							$lgg= Langganan::find($lgn->langganan_id);
							$lgg->status=0;
							$lgg->save();
						}
					}
				}
			}
			else{
				// Lewat Userman
				foreach($hotspot as $row){
					if($lgn->username == $row["username"]){ 
						// echo $lgn->username."<br/>";
						if(isset($row["actual-profile"]) && $row["disabled"] == "false"){
							echo $row["username"]." ".$row["actual-profile"]." ".$row["disabled"]."<br/>";
							// $lgg= Langganan::find($lgn->langganan_id);
							// $lgg->status=1;
							// $lgg->save();
						}
					}
				}
				
				// if(isset($username) && $username!=""){

				// }
				// $API->comm("/tool/user-manager/user/clear-profiles", array(
				// 	"numbers" => "$username",
				// ));
				
				// if($status == 1){
				// 	$API->comm("/tool/user-manager/user/create-and-activate-profile", array(
				// 		"numbers" => "$username",
				// 		"customer"=> "admin",
				// 		"profile" => "$layanan->profile",
				// 	));
				// }
			}
		}
			
		// $res= "success,Customer has been saved!";
		return $binding;
		 
		// Hotspot Mikrotik
		// iki hotspot nek lewat mikrotik
		// $API = new RouterosAPI();
		// $iphost=config('services.hotspotm.hotspotmhost');
		// $userhost=config('services.hotspotm.hotspotmuser');
		// $passwdhost=config('services.hotspotm.hotspotmpass');
		// if ($API->connect($iphost, $userhost, $passwdhost)){
		// 	$API->comm("/ip/hotspot/active/remove", array(
		// 		"numbers" => "$username",
		// 	));
		// 	$API->disconnect();
		// 	$res= "success,Customer has been saved!";
		// }else{
		// 	$res= "error,Cannot connect to the router";
		// }
		
	}

	public function removeactive($langganan){
		$res="";
		 
		$iphost=config('services.hotspotbinding.bindinghost');//mikrotik
		$userhost=config('services.hotspotbinding.bindinguser');
		$passwdhost=config('services.hotspotbinding.bindingpass');
		
		$config =(new Config())
		->set('host', $iphost) 
		->set('user', $userhost)
		->set('pass', $passwdhost);
			
		$client = new Client($config); 
		$query = new Query('/ip/hotspot/active/print');
		$active = $client->query($query)->read();
		usleep(20000); 
		
		foreach($langganan as $lgg){
			if(!$lgg->username) return "error, Username tidak ditemukan.";
			foreach($active as $act){
				if($act["user"] == $lgg->username){
					$q = (new Query('/ip/hotspot/active/remove'))
						->equal('.id',  $act['.id']);
					$client->query($q)->read(); 
					usleep(20000);
				}
			}
			
			
		}

		$iphost=config('services.hotspot.hotspothost');//userman
		$userhost=config('services.hotspot.hotspotuser');
		$passwdhost=config('services.hotspot.hotspotpass');
		$config =(new Config())
		->set('host', $iphost) 
		->set('user', $userhost)
		->set('pass', $passwdhost);
			
		$client = new Client($config); 
		
		foreach($langganan as $lgg){
			if(!$lgg->username) return "error, Username tidak ditemukan.";
			
			$q = (new Query('/tool/user-manager/session/remove'))
					->equal('numbers',  $lgg->username);
				$client->query($q)->read(); 
				usleep(20000);
		}
			
		$res .= $lgg->cust_id." active removed successfully.";
		 

		return $res;
	}
}
