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
    public function persistSubscriptionStatus($subscriptionId, $status)
    {
        if (!(is_int($subscriptionId) || is_string($subscriptionId))
            || preg_match('/^[1-9][0-9]*$/D', (string) $subscriptionId) !== 1
            || (string) (int) $subscriptionId !== (string) $subscriptionId
            || !in_array((string) $status, ['0', '1'], true)) {
            return false;
        }

        $serviceName = DB::table('langganan')
            ->join('layanan', 'layanan.id', '=', 'langganan.layanan_id')
            ->where('langganan.id', (int) $subscriptionId)
            ->value('layanan.nama');

        if ($serviceName === null) {
            return false;
        }

        if (stripos((string) $serviceName, 'FTTH') !== false) {
            // FTTH keeps status=0. Its isolated state is stored separately.
            $isolir = (int) $status === 1 ? 0 : 1;
            DB::table('langganan')->where('id', (int) $subscriptionId)
                ->update(['status' => 0, 'isolir' => $isolir]);
            $actual = DB::table('langganan')->where('id', (int) $subscriptionId)
                ->first(['status', 'isolir']);

            return $actual !== null
                && (int) $actual->status === 0
                && (int) $actual->isolir === $isolir;
        }

        DB::table('langganan')->where('id', (int) $subscriptionId)
            ->update(['status' => (int) $status]);
        $actual = DB::table('langganan')->where('id', (int) $subscriptionId)
            ->value('status');

        return $actual !== null && (int) $actual === (int) $status;
    }

    protected function applyStatusAfterRouter($subscriptionId, $status, callable $routerWrite, callable $readBack)
    {
        // Reject invalid targets before issuing any RouterOS write.
        if (!(is_int($subscriptionId) || is_string($subscriptionId))
            || preg_match('/^[1-9][0-9]*$/D', (string) $subscriptionId) !== 1
            || (string) (int) $subscriptionId !== (string) $subscriptionId
            || !in_array((string) $status, ['0', '1'], true)
            || !DB::table('langganan')->where('id', (int) $subscriptionId)->exists()) {
            return false;
        }

        return RouterStatusCommitter::commit(
            $routerWrite,
            function () use ($subscriptionId, $status) {
                return $this->persistSubscriptionStatus($subscriptionId, $status);
            },
            $readBack
        );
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


  public function updateMikrotik($lgn_id, $cust_id, $status, $username)
  {
    if (!in_array((string) $status, ['0', '1'], true)) {
      return "error,Status tidak valid!";
    }

    $lgn = Langganan::find($lgn_id);
    if (!$lgn) {
      return "error,Langganan tidak ditemukan!";
    }

    $layanan = Layanan::find($lgn->layanan_id);
    if (!$layanan) {
      return "error,Layanan tidak ditemukan!";
    }

    $serviceName = strtoupper((string) $layanan->nama);
    $isFtth = Str::contains($serviceName, 'FTTH');
    $isPppoe = Str::contains($serviceName, 'PPPOE');
    $isHotspot = Str::contains($serviceName, 'HOTSPOT');
    $isBinding = $isHotspot && Str::contains($serviceName, 'BINDING');

    if (!$isFtth && !$isPppoe && !$isHotspot) {
      return "error,Jenis layanan tidak dikenali!";
    }

    // FTTH, PPPoE, and Hotspot Binding are matched by customer ID.
    // Hotspot User Manager is matched by its unique username instead.
    if (!$isHotspot || $isBinding) {
      if ($cust_id === null || trim((string) $cust_id) === '') {
        return "error,Customer ID kosong!";
      }
    }

    try {
      /*
       * FTTH
       */
      if ($isFtth) {
        // Keep the existing FTTH disabled-state convention.
        $disabled = ((int) $status === 1) ? 'yes' : 'no';
        $rows = MikroTik::firewallAddressList('isolir-ftth');
        $entryId = RouterCustomerMatcher::uniqueEntryId($rows, $cust_id);

        if ($entryId === null) {
          return "error,Customer FTTH tidak ditemukan atau entry tidak unik!";
        }

        $ok = RouterStatusCommitter::commit(
          function () use ($entryId, $disabled) {
            return MikroTik::setAddressList(
              $entryId,
              ['disabled' => $disabled]
            ) === true;
          },
          function () {
            // updateMikrotik leaves local status persistence to its caller.
            return true;
          },
          function () use ($entryId, $disabled, $cust_id) {
            $latest = MikroTik::firewallAddressList('isolir-ftth');

            return RouterCustomerMatcher::uniqueEntryId(
              $latest,
              $cust_id
            ) === (string) $entryId
              && RouterStatusCommitter::entryHasValue(
                $latest,
                $entryId,
                'disabled',
                $disabled
              );
          }
        );

        return $ok
          ? "success,Customer FTTH berhasil diverifikasi!"
          : "error,Perubahan status FTTH gagal diverifikasi!";
      }

      /*
       * PPPoE
       */
      if ($isPppoe) {
        $config = (new Config())
          ->set('host', config('services.pppoemikrotik.pppoehost'))
          ->set('user', config('services.pppoemikrotik.pppoeuser'))
          ->set('pass', config('services.pppoemikrotik.pppoepass'));

        $client = new Client($config);
        $secret = $client->query(new Query('/ppp/secret/print'))->read();
        $active = $client->query(new Query('/ppp/active/print'))->read();

        $entryId = RouterCustomerMatcher::uniqueEntryId($secret, $cust_id);
        if ($entryId === null) {
          return "error,PPPoE customer tidak ditemukan atau entry tidak unik!";
        }

        $matchedSecret = null;
        foreach ($secret as $row) {
          if (
            isset($row['.id'], $row['comment'])
            && (string) $row['.id'] === (string) $entryId
            && RouterCustomerMatcher::matches($row['comment'], $cust_id)
          ) {
            $matchedSecret = $row;
            break;
          }
        }

        if ($matchedSecret === null) {
          return "error,PPPoE secret tidak dapat diverifikasi!";
        }

        $profile = (
          trim((string) $layanan->profile) === ''
          || (int) $status === 0
        ) ? 'isolir' : $layanan->profile;

        $setSecret = (new Query('/ppp/secret/set'))
          ->equal('.id', $entryId)
          ->equal('profile', $profile);

        $ok = RouterStatusCommitter::commit(
          function () use ($client, $setSecret, $active, $cust_id) {
            if (!RouterStatusCommitter::routerOsAcknowledged(
              $client->query($setSecret)->read()
            )) {
              return false;
            }

            // Remove every active PPPoE session belonging to this customer.
            foreach ($active as $row) {
              if (
                isset($row['.id'], $row['comment'])
                && RouterCustomerMatcher::matches($row['comment'], $cust_id)
              ) {
                $remove = (new Query('/ppp/active/remove'))
                  ->equal('.id', $row['.id']);

                if (!RouterStatusCommitter::routerOsAcknowledged(
                  $client->query($remove)->read()
                )) {
                  return false;
                }
              }
            }

            return true;
          },
          function () use ($lgn_id, $status) {
            return $this->persistSubscriptionStatus($lgn_id, $status);
          },
          function () use ($client, $entryId, $profile, $cust_id) {
            $latestSecret = $client->query(
              new Query('/ppp/secret/print')
            )->read();

            if (
              RouterCustomerMatcher::uniqueEntryId(
                $latestSecret,
                $cust_id
              ) !== (string) $entryId
              || !RouterStatusCommitter::entryHasValue(
                $latestSecret,
                $entryId,
                'profile',
                $profile
              )
            ) {
              return false;
            }

            // Confirm that no active session for this customer remains.
            $latestActive = $client->query(
              new Query('/ppp/active/print')
            )->read();

            foreach ($latestActive as $row) {
              if (
                isset($row['comment'])
                && RouterCustomerMatcher::matches($row['comment'], $cust_id)
              ) {
                return false;
              }
            }

            return true;
          }
        );

        return $ok
          ? "success,Customer PPPoE berhasil diverifikasi!"
          : "error,Perubahan status PPPoE gagal diverifikasi!";
      }

      /*
       * HOTSPOT
       */
      $disabled = ((int) $status === 1) ? 'no' : 'yes';

      if ($isBinding) {
        $config = (new Config())
          ->set('host', config('services.hotspotbinding.bindinghost'))
          ->set('user', config('services.hotspotbinding.bindinguser'))
          ->set('pass', config('services.hotspotbinding.bindingpass'));

        $client = new Client($config);
        $rows = $client->query(
          new Query('/ip/hotspot/ip-binding/print')
        )->read();

        $entryId = RouterCustomerMatcher::uniqueEntryId($rows, $cust_id);
        if ($entryId === null) {
          return "error,Hotspot binding tidak ditemukan atau entry tidak unik!";
        }

        $query = (new Query('/ip/hotspot/ip-binding/set'))
          ->equal('.id', $entryId)
          ->equal('disabled', $disabled);

        $ok = RouterStatusCommitter::commit(
          function () use ($client, $query) {
            return RouterStatusCommitter::routerOsAcknowledged(
              $client->query($query)->read()
            );
          },
          function () use ($lgn_id, $status) {
            return $this->persistSubscriptionStatus($lgn_id, $status);
          },
          function () use ($client, $entryId, $disabled, $cust_id) {
            $latest = $client->query(
              new Query('/ip/hotspot/ip-binding/print')
            )->read();

            return RouterCustomerMatcher::uniqueEntryId(
              $latest,
              $cust_id
            ) === (string) $entryId
              && RouterStatusCommitter::entryHasValue(
                $latest,
                $entryId,
                'disabled',
                $disabled
              );
          }
        );

        return $ok
          ? "success,Hotspot binding berhasil diverifikasi!"
          : "error,Perubahan Hotspot binding gagal diverifikasi!";
      }

      /*
       * HOTSPOT USER MANAGER
       */
      $username = trim((string) $username);
      if (
        $username === ''
        || DB::table('langganan')->where('username', $username)->count() !== 1
      ) {
        return "error,Username kosong atau dipakai beberapa langganan!";
      }

      $config = (new Config())
        ->set('host', config('services.hotspot.hotspothost'))
        ->set('user', config('services.hotspot.hotspotuser'))
        ->set('pass', config('services.hotspot.hotspotpass'));

      $client = new Client($config);
      $query = (new Query('/tool/user-manager/user/set'))
        ->equal('numbers', $username)
        ->equal('disabled', $disabled);

      $ok = RouterStatusCommitter::commit(
        function () use ($client, $query) {
          return RouterStatusCommitter::routerOsAcknowledged(
            $client->query($query)->read()
          );
        },
        function () use ($lgn_id, $status) {
            return $this->persistSubscriptionStatus($lgn_id, $status);
          },
        function () use ($client, $username, $disabled) {
          $latest = $client->query(
            new Query('/tool/user-manager/user/print')
          )->read();

          return RouterStatusCommitter::usernameHasDisabled(
            $latest,
            $username,
            $disabled
          );
        }
      );

      return $ok
        ? "success,Hotspot User Manager berhasil diverifikasi!"
        : "error,Perubahan Hotspot User Manager gagal diverifikasi!";

    } catch (\Throwable $exception) {
      report($exception);

      return "error,Koneksi atau verifikasi router mengalami kegagalan!";
    }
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
