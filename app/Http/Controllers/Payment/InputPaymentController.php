<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Jobs\SendGroupTelegramJob;
use App\Helpers\Helper;
use App\Models\Customer;
use App\Models\Layanan;
use App\Models\Langganan;
use App\Models\Invoice;
use Carbon\Carbon;
use App\Models\Setting;
use Auth;
use App\Mikromon;
use App\Support\PaymentEffectOutbox;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use laravelcollective\remote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;

class InputPaymentController extends Controller
{
    /**
     * Repeated HTTP POSTs must not create duplicate invoices. Row uniqueness
     * is enforced by MariaDB, and failed submissions roll back automatically.
     */
    private $postCommitActions = [];

    private function submitOnce(Request $request, callable $store)
    {
        $request->validate(['submission_key' => 'required|uuid']);

        // An outer transaction would postpone the real commit until AFTER
        // these callbacks. Reject nesting rather than running router writes
        // against uncommitted payment data.
        if (DB::transactionLevel() !== 0) {
            throw new \RuntimeException('Payment submission requires an outermost transaction.');
        }

        // Fail closed BEFORE payment_submissions or invoice is touched.
        // This prevents a partially deployed application from accepting cash
        // when its required outbox or receipt metadata migration is missing.
        foreach ([
            'payment_submissions' => ['submission_key'],
            'payment_effect_outbox' => ['submission_key', 'effect_type', 'target_id', 'status', 'attempted_at'],
            'invoice' => ['received_at', 'billing_period'],
        ] as $table => $columns) {
            if (!Schema::hasTable($table)) {
                throw new \RuntimeException('Payment schema is not ready. Contact an administrator.');
            }
            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    throw new \RuntimeException('Payment schema is not ready. Contact an administrator.');
                }
            }
        }

        // Never run external effects inside a payment transaction. Reset on
        // every attempt (including deadlock retries), and on duplicate POSTs.
        $response = DB::transaction(function () use ($request, $store) {
            $this->postCommitActions = [];
            $inserted = DB::table('payment_submissions')->insertOrIgnore([
                'submission_key' => $request->input('submission_key'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (!$inserted) {
                return redirect()->route('payment_input.index')
                    ->with('warning', 'Pembayaran sudah diproses. Periksa riwayat sebelum menginput ulang.');
            }
            return $store();
        }, 3);

        // Only reached after the transaction commits successfully. A router
        // or Telegram failure cannot roll back an already recorded receipt.
        $actions = $this->postCommitActions;
        $this->postCommitActions = [];
        foreach ($actions as $action) {
            try {
                $action();
            } catch (\Throwable $e) {
                // Never log credentials, router addresses or customer IDs.
                \Log::warning('Payment post-commit external effect failed');
            }
        }
        return $response;
    }

    private function deferRouterUpdate($submissionKey, $subscriptionId, $custId, $username)
    {
        if (!$this->shouldUpdateMikrotik()) {
            return;
        }
        // This insert is part of the invoice transaction and survives a
        // process crash after commit. Never automatically replay router writes.
        if (!PaymentEffectOutbox::record($submissionKey, PaymentEffectOutbox::ROUTER, $subscriptionId)) {
            return;
        }
        $this->postCommitActions[] = function () use ($submissionKey, $subscriptionId, $custId, $username) {
            // Claim before network/dispatch. A crashed attempt remains
            // in_progress_unverified and must never be replayed blindly.
            if (!PaymentEffectOutbox::claim($submissionKey, PaymentEffectOutbox::ROUTER, $subscriptionId)) {
                \Log::warning('Payment post-commit effect could not be claimed');
                return;
            }
            $status = 'needs_review';
            try {
                $result = (new Mikromon())->updateMikrotik($subscriptionId, $custId, 1, $username);
                if (is_string($result) && strpos($result, 'success,') === 0) {
                    // Legacy success text does NOT prove a router read-back.
                    $status = 'attempted_unverified';
                } else {
                    \Log::warning('Payment post-commit router response requires review');
                }
            } finally {
                PaymentEffectOutbox::mark($submissionKey, PaymentEffectOutbox::ROUTER, $subscriptionId, $status);
            }
        };
    }

    private function deferTelegramNotification($submissionKey, $invoiceId)
    {
        if (!PaymentEffectOutbox::record($submissionKey, PaymentEffectOutbox::TELEGRAM, $invoiceId)) {
            return;
        }
        $this->postCommitActions[] = function () use ($submissionKey, $invoiceId) {
            // Claim before network/dispatch. A crashed attempt remains
            // in_progress_unverified and must never be replayed blindly.
            if (!PaymentEffectOutbox::claim($submissionKey, PaymentEffectOutbox::TELEGRAM, $invoiceId)) {
                \Log::warning('Payment post-commit effect could not be claimed');
                return;
            }
            $status = 'needs_review';
            try {
                dispatch(new SendGroupTelegramJob($invoiceId));
                // Dispatch is not proof that a recipient got the message.
                $status = 'dispatched_unverified';
            } finally {
                PaymentEffectOutbox::mark($submissionKey, PaymentEffectOutbox::TELEGRAM, $invoiceId, $status);
            }
        };
    }

    /**
     * Keep router changes enabled by default. Only an explicit opt-out on the
     * isolated local payment_test database skips MikroTik during manual tests.
     */
    private function isIsolatedPaymentTest()
    {
        return app()->environment('local')
            && DB::connection()->getDatabaseName() === 'payment_test';
    }

    private function shouldUpdateMikrotik()
    {
        return !(app()->environment('local')
            && DB::connection()->getDatabaseName() === 'payment_test'
            && !config('services.mikrotik.write_enabled', true));
    }

    public function index()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Payment"]
      ];

      $customer = Customer::all();
      return view('pages.payment.input.index', compact('pageConfigs', 'breadcrumbs', 'customer'));
    }

    public function payment(Request $request)
    {
        return $this->submitOnce($request, function () use ($request) {
            return $this->storePayment($request);
        });
    }

    private function storePayment(Request $request)
    {
        // Validation must throw inside submitOnce's DB transaction; a
        // redirect here would commit an unused submission_key.
        if (!$request->customer) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'customer' => 'Pilih Customer terlebih dahulu!',
            ]);
        }
        $customer = Customer::find($request->customer);
        if (!$customer) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'customer' => 'Customer tidak terdaftar!',
            ]);
        }
		
		$total=0;
		$ttl_lgn = DB::table('langganan')
				->select('customer.id','customer.cust_id','customer.nama','langganan.id as langganan_id', 'langganan.harga', 'langganan.harga_pajak',)
	  			->join('customer','langganan.customer_id','customer.id')
				->where('customer.id','=',$request->customer)
				->get();
				
		foreach($ttl_lgn as $lgg)
		{
			$nama = $lgg->nama;
			// array_push($lgn_id,$lgg->langganan_id);
			$total +=$lgg->harga + $lgg->harga_pajak;
		}	

		$langganan_id = explode(',',$request->langganan_id);
		$layanan_id = explode(',',$request->layanan_id);
		$nama_layanan = explode(',',$request->nama_layanan);
		$harga = explode(',',$request->harga);
		$mbayar = explode(',',$request->bayar);

        // Validate regular-payment allocations on the server, since hidden
        // form fields can be modified or become stale after an invoice edit.
        $count = count($langganan_id);
        if ($count < 1 || count($layanan_id) !== $count
            || count($nama_layanan) !== $count || count($harga) !== $count
            || count($mbayar) !== $count) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bayar' => 'Detail pembayaran tidak sesuai. Muat ulang halaman.',
            ]);
        }

        $setting = Setting::where('key', 'lock_input')->first();
        $lockedNextMonth = $setting && (int) $setting->value === 1;
        $billingStart = $lockedNextMonth
            ? Carbon::now()->addMonth()->startOfMonth()
            : Carbon::now()->startOfMonth();
        $billingEnd = $billingStart->copy()->addMonth();
        $subscriptions = Langganan::where('customer_id', $customer->id)
            ->whereIn('id', $langganan_id)
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $submittedAmounts = [];

        for ($i = 0; $i < $count; $i++) {
            $subscription = $subscriptions->get($langganan_id[$i]);
            $amount = $mbayar[$i];
            if (!$subscription
                || !ctype_digit((string) $amount)
                || (int) $amount <= 0
                || (int) $layanan_id[$i] !== (int) $subscription->layanan_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bayar' => 'Langganan atau nominal pembayaran tidak valid.',
                ]);
            }

            $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
            if ($charge <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bayar' => 'Tarif langganan tidak valid.',
                ]);
            }

            // Never use client-provided tariff/description as authoritative.
            $harga[$i] = $charge;
            $service = Layanan::find($subscription->layanan_id);
            $nama_layanan[$i] = $service ? $service->nama : $nama_layanan[$i];
            $key = $subscription->id;
            if (!isset($submittedAmounts[$key])) {
                $submittedAmounts[$key] = 0;
            }
            $submittedAmounts[$key] += (int) $amount;
        }

        foreach ($submittedAmounts as $subscriptionId => $amount) {
            $subscription = $subscriptions->get($subscriptionId);
            $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
            $alreadyPaid = DB::table('invoice')
                ->where('langganan_id', $subscriptionId)
                ->whereRaw('COALESCE(billing_period, DATE(payment_date)) >= ?', [$billingStart->toDateString()])
                ->whereRaw('COALESCE(billing_period, DATE(payment_date)) < ?', [$billingEnd->toDateString()])
                ->sum('bayar');
            if ($amount + (int) $alreadyPaid > $charge) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bayar' => 'Pembayaran melebihi sisa tagihan periode '
                        . $billingStart->format('Y-m') . '. Muat ulang halaman untuk melihat nominal terbaru.',
                ]);
            }
        }

		$bayar = 0;
		$nomor = [];
		foreach($mbayar as $b){
			$bayar += $b;
		}
		$tgl_bayar="";
		$lgg_id=array();
		$invoices=[];
		$invoiceNumber = Helper::setNomorInvoice();
		if(count($langganan_id)>1){
			for($i=0; $i<count($langganan_id);$i++){
				array_push($lgg_id,$langganan_id[$i]);
				$invoice = new Invoice;
				$invoice->nomor = $invoiceNumber;
				$invoice->customer_id = $customer->id;
				$invoice->langganan_id = $langganan_id[$i];
				$invoice->user_id = Auth::id();
				$invoice->layanan_id = $layanan_id[$i];
				$invoice->nama_layanan = $nama_layanan[$i];
				$invoice->harga = $harga[$i];
				$invoice->bayar = $mbayar[$i];
				if (Setting::where('key', 'lock_input')->first()->value==1) {
					$tgl_bayar = Carbon::now()->addMonth()->startOfMonth();
					$invoice->payment_date = $tgl_bayar;
				}else {
					$tgl_bayar = Carbon::now();
					$invoice->payment_date=$tgl_bayar;
				}
				
				
				$langganan = Langganan::find($langganan_id[$i]);
				$langganan->status=1;
				$langganan->save();
				// Preserve the legacy payment_date for subscription checks and cron.
				// New fields distinguish cash receipt date from billing allocation.
				$invoice->received_at = Carbon::now();
				$invoice->billing_period = Carbon::parse($invoice->payment_date)->startOfMonth()->toDateString();
				$invoice->save();
				$this->deferRouterUpdate($request->input('submission_key'), $langganan_id[$i], $customer->cust_id, $langganan->username);
				array_push($nomor, $invoice->nomor); 
				
				array_push($invoices,$invoice);
			}
		}
		else{
			$invoice = new Invoice;
			$invoice->nomor = $invoiceNumber;
			$invoice->customer_id = $customer->id;
			$invoice->langganan_id = $request->langganan_id;
			$invoice->user_id = Auth::id();
			$invoice->layanan_id = $request->layanan_id;
			$invoice->nama_layanan = $nama_layanan[0];
			$invoice->harga = $harga[0];
			$invoice->bayar = $mbayar[0];
			array_push($lgg_id,$request->langganan_id);
			if (Setting::where('key', 'lock_input')->first()->value==1) {
				$tgl_bayar = Carbon::now()->addMonth()->startOfMonth();
				$invoice->payment_date = $tgl_bayar;
			}else {
				$tgl_bayar = Carbon::now();
				$invoice->payment_date=$tgl_bayar;
			}
			$langganan = Langganan::find($request->langganan_id);
			$langganan->status=1;
			$langganan->save();
			// Preserve the legacy payment_date for subscription checks and cron.
			// New fields distinguish cash receipt date from billing allocation.
			$invoice->received_at = Carbon::now();
			$invoice->billing_period = Carbon::parse($invoice->payment_date)->startOfMonth()->toDateString();
			$invoice->save();
			$this->deferRouterUpdate($request->input('submission_key'), $request->langganan_id, $customer->cust_id, $langganan->username);
			 
			array_push($nomor, $invoice->nomor);
			array_push($invoices,$invoice);

		}
		if (!$this->isIsolatedPaymentTest()
			&& (int) Carbon::now()->format('d') >= 6
			&& (int) Carbon::now()->format('d') <= 20
			&& !empty($invoices)) {
			// One job per receipt, not per subscription or prepaid month.
			$this->deferTelegramNotification($request->input('submission_key'), $invoices[0]->id);
		}

		$pageConfigs = Helper::getPageConfigs();
		$breadcrumbs = [
			["link" => "/", "name" => __('locale.Home')], ["name" => "Payment"]
		];
		$lgg_id = implode(",", $lgg_id);
		$first_day = Carbon::now()->startOfMonth();
		$sudah=0;
		$pasts = DB::table('invoice')
			->select('invoice.bayar')
			->join('customer','customer.id','=','invoice.customer_id')
			->join('langganan','langganan.id','=','invoice.langganan_id')
			->where('invoice.customer_id','=',$request->customer)
			->where('invoice.payment_date', '>=',$first_day)
			->wherenotin('invoice.nomor',$nomor)
			->get();
			foreach($pasts as $past)
			{
				$sudah += intval($past->bayar);
				// return $this->responseSuccess($sudah);
			}
			
		$nomor = implode(",", array_unique($nomor));
		$selisih= $total-$sudah-$bayar;
		$subtotal=$total-$sudah;

		$text ='---------
*Pembayaran*
Tanggal Bayar: '.$tgl_bayar.' 
Kode Pelanggan : '.$customer->cust_id.' 
Nama : '.$customer->nama.' 
Harga : '.number_format($total).' ';
if($sudah>0){
$text .='
Sudah Bayar : '.number_format($sudah).' ';
}
$text .='
Subtotal : '.number_format($subtotal).' 
Bayar : '.number_format($bayar).' ';
if($selisih>0)
	{
	$text .='
Kurang Bayar Rp. '.number_format(abs($selisih),0,".",",").' ';
}
else if( $selisih<0 ){
	$text .='
Lebih Bayar Rp. '.number_format(abs($selisih),0,".",",").' ';
}
$text .= '
---------';

		//  $number = "6289606461811";   // no hp / id group tujuan
        
        // // pastikan format nomor: 628xxxxx
        // $jid = $number . "@s.whatsapp.net";
		// $jid = "120363040996497199@g.us";
        // $response = Http::post('http://10.1.1.14:3000/send/message', [
        //     'phone' => $jid,
        //     'message' => $text
        // ]); 

		return view('pages.payment.input.success', compact('pageConfigs', 'breadcrumbs', 'customer', 'invoices', 'nomor', 'lgg_id', 'bayar', 'total', 'tgl_bayar', 'sudah','subtotal','selisih'));
    }

	 
    public function prepaid(Request $request)
    {
        return $this->submitOnce($request, function () use ($request) {
            return $this->storePrepaid($request);
        });
    }

    private function storePrepaid(Request $request)
    {
		$tanggal = $request->tanggal;
		$nominal = $request->nominal; 
		$langganan_id = $request->lgn_id;
		$layanan_id = $request->layanan_id;
		$nama_layanan = $request->nama_layanan;
		$harga = $request->harga;
		// return dd($harga);
			 
        // Validation must throw inside submitOnce's DB transaction; a
        // redirect here would commit an unused submission_key.
        if (!$request->customer) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'customer' => 'Pilih Customer terlebih dahulu!',
            ]);
        }
        $customer = Customer::find($request->customer);
        if (!$customer) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'customer' => 'Customer tidak terdaftar!',
            ]);
        }
		
		// $langganan_id = [];
		// $layanan_id = [];
		// $nama_layanan = [];
		// $harga = [];
		$total=0;
		$ttl_lgn = DB::table('langganan')
				->select('customer.id','customer.cust_id','customer.nama','langganan.id as langganan_id', 'langganan.harga', 'langganan.harga_pajak', 'langganan.layanan_id', 'layanan.nama as nama_layanan')
	  			->join('customer','langganan.customer_id','customer.id')
				->join('layanan','langganan.layanan_id','layanan.id')
				->where('customer.id','=',$request->customer)
				->get();
				
		foreach($ttl_lgn as $lgg)
		{
			$nama = $lgg->nama; 
			

			// array_push($langganan_id,$lgg->langganan_id);
			// array_push($layanan_id,$lgg->layanan_id);
			// array_push($nama_layanan,$lgg->nama_layanan);
			// array_push($harga,($lgg->harga + $lgg->harga_pajak));
		}	
		
	 
		$bayar = 0;
		$nomor = [];
		foreach($nominal as $b){
			$bayar += $b;
		}
		$tgl_bayar="";
		$lgg_id=array();
		$invoices=[];
		$sudah_bayar=0;
        // Validate allocations before creating the receipt number. Every
        // subscription must belong to the selected customer and amounts must
        // not exceed the remaining charge for that billing month.
        $request->validate([
            'customer' => 'required|integer|exists:customer,id',
            'tanggal' => 'required|array|min:1',
            'tanggal.*' => 'required|date_format:Y-m-d',
            'lgn_id' => 'required|array|min:1',
            'lgn_id.*' => 'required|integer',
            'nominal' => 'required|array|min:1',
            'nominal.*' => 'required|integer|min:1',
        ]);

        $lineCount = count($tanggal);
        if (!is_array($nominal) || !is_array($langganan_id)
            || !is_array($layanan_id) || !is_array($nama_layanan)
            || !is_array($harga) || $lineCount !== count($nominal)
            || $lineCount !== count($langganan_id)
            || $lineCount !== count($layanan_id)
            || $lineCount !== count($nama_layanan)
            || $lineCount !== count($harga)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'tanggal' => 'Jumlah detail prepaid tidak sesuai. Muat ulang formulir.',
            ]);
        }

        $subscriptions = Langganan::where('customer_id', $customer->id)
            ->whereIn('id', $langganan_id)->get()->keyBy('id');
        $periodAmounts = [];
        $periodLimits = [];

        for ($j = 0; $j < $lineCount; $j++) {
            $subscription = $subscriptions->get($langganan_id[$j]);
            if (!$subscription) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'lgn_id' => 'Langganan bukan milik customer ini.',
                ]);
            }

            $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
            $paid = (int) $nominal[$j];
            $period = Carbon::createFromFormat('Y-m-d', $tanggal[$j])->startOfMonth();
            $key = $subscription->id . ':' . $period->format('Y-m');
            if ($charge <= 0 || $paid <= 0 || (int) $layanan_id[$j] !== (int) $subscription->layanan_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'nominal' => 'Data layanan atau nominal prepaid tidak valid.',
                ]);
            }

            // Do not trust tariff and service metadata from hidden inputs.
            $harga[$j] = $charge;
            $service = Layanan::find($subscription->layanan_id);
            $nama_layanan[$j] = $service ? $service->nama : $nama_layanan[$j];

            if (!isset($periodAmounts[$key])) {
                $periodAmounts[$key] = 0;
                $periodLimits[$key] = $charge;
            }
            $periodAmounts[$key] += $paid;
            if ($periodAmounts[$key] > $periodLimits[$key]) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'nominal' => 'Total prepaid melebihi tagihan untuk periode ' . $period->format('Y-m') . '.',
                ]);
            }
        }

        // Lock each subscription while reading existing installments to
        // prevent concurrent submissions from overpaying the same period.
        $lockedSubscriptions = Langganan::where('customer_id', $customer->id)
            ->whereIn('id', $langganan_id)->orderBy('id')->lockForUpdate()->get();
        foreach ($periodAmounts as $key => $amount) {
            list($subscriptionId, $periodKey) = explode(':', $key);
            $periodStart = Carbon::createFromFormat('Y-m-d', $periodKey . '-01')->startOfDay();
            $periodEnd = $periodStart->copy()->addMonth();
            $alreadyPaid = DB::table('invoice')
                ->where('langganan_id', (int) $subscriptionId)
                ->whereRaw('COALESCE(billing_period, DATE(payment_date)) >= ?', [$periodStart->toDateString()])
                ->whereRaw('COALESCE(billing_period, DATE(payment_date)) < ?', [$periodEnd->toDateString()])
                ->sum('bayar');

            if ($alreadyPaid + $amount > $periodLimits[$key]) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'nominal' => 'Tagihan ' . $periodKey . ' sudah lunas atau sisa tagihannya lebih kecil dari nominal input.',
                ]);
            }
        }

		$invoiceNumber = Helper::setNomorInvoice();
		for($j=0;$j<count($langganan_id);$j++){
			 

			array_push($lgg_id,$langganan_id[$j]);
			 
			$invoice = new Invoice;
			$invoice->nomor = $invoiceNumber;
			$invoice->customer_id = $customer->id;
			$invoice->langganan_id = $langganan_id[$j];
			$invoice->user_id = Auth::id();
			$invoice->layanan_id = $layanan_id[$j];
			$invoice->nama_layanan = $nama_layanan[$j];
			$invoice->harga = $harga[$j];
			$total +=$harga[$j];
			$invoice->bayar = $nominal[$j];
			$tgl_bayar = Carbon::parse($tanggal[$j].' 00:00:00');
			$invoice->payment_date = $tgl_bayar;
			// Preserve the legacy payment_date for subscription checks and cron.
			// New fields distinguish cash receipt date from billing allocation.
			$invoice->received_at = Carbon::now();
			$invoice->billing_period = Carbon::parse($invoice->payment_date)->startOfMonth()->toDateString();
			$invoice->save();
			if(Carbon::parse($tanggal[$j])==Carbon::today()){
				$langganan = Langganan::find($langganan_id[$j]);
				$langganan->status=1;
				$langganan->save();
				$this->deferRouterUpdate($request->input('submission_key'), $langganan_id[$j], $customer->cust_id, $langganan->username);
			}
			 
			
			array_push($nomor, $invoice->nomor);
			array_push($invoices,$invoice);
			
		}

		
		if (!$this->isIsolatedPaymentTest()
			&& (int) Carbon::now()->format('d') >= 6
			&& (int) Carbon::now()->format('d') <= 20
			&& !empty($invoices)) {
			// One job per receipt, not per subscription or prepaid month.
			$this->deferTelegramNotification($request->input('submission_key'), $invoices[0]->id);
		}

		$pageConfigs = Helper::getPageConfigs();
		$breadcrumbs = [
			["link" => "/", "name" => __('locale.Home')], ["name" => "Payment"]
		];
		$lgg_id = implode(",", $lgg_id);
		$first_day = $tgl_bayar->startOfMonth();
		$sudah=0;
		$pasts = DB::table('invoice')
			->select('invoice.bayar')
			->join('customer','customer.id','=','invoice.customer_id')
			->join('langganan','langganan.id','=','invoice.langganan_id')
			->where('invoice.customer_id','=',$request->customer)
			->where('invoice.payment_date', '>=',$first_day)
			->wherenotin('invoice.nomor',$nomor)
			->get();
			foreach($pasts as $past)
			{
				$sudah += intval($past->bayar); 
			}
		$sudah_bayar+=$sudah;	
		$nomor = implode(",", array_unique($nomor));
		 
		$text ='------------------
*Pembayaran*
Kode Pelanggan : '.$customer->cust_id.' 
Nama : '.$customer->nama ;
$j=0;
$subtotal=0;
$selisih=0;
$total_bayar=0;
foreach($invoices as $i){
$text .='
Tanggal Bayar : '.$i->payment_date.' 
No. Invoice : '.$i->nomor.'
Layanan : '.$i->nama_layanan.'
Harga : '.number_format($i->harga).'
Bayar : '.number_format($i->bayar).' ';


$text .= '
------------------';
$j++;

}
if($sudah_bayar>0){
$text .='
Sudah Bayar : '.number_format($sudah_bayar).' ';
}
$selisih+= $total-$sudah_bayar-$bayar;
$subtotal+=$total-$sudah_bayar;
$total_bayar+=$i->bayar;
$text .='
Subtotal : '.number_format($subtotal).' 
Bayar : '.number_format($bayar).' ';
if($selisih>0)
	{
	$text .='
Kurang Bayar Rp. '.number_format(abs($selisih),0,".",",").' ';
}
else if( $selisih<0 ){
	$text .='
Lebih Bayar Rp. '.number_format(abs($selisih),0,".",",").' ';
}
$text .= '
------------------';
		
        // $jid = "120363040996497199@g.us";

        // $response = Http::post('http://10.1.1.14:3000/send/message', [
        //     'phone' => $jid,
        //     'message' => $text
        // ]); 
		return view('pages.payment.input.success', compact('pageConfigs', 'breadcrumbs', 'customer', 'invoices', 'nomor', 'lgg_id', 'bayar', 'total', 'tgl_bayar', 'sudah','subtotal','selisih'));
    }

	 
}