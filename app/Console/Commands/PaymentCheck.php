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

class PaymentCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payment:check {--preview : Periksa status tagihan tanpa perubahan database atau MikroTik}';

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
    /**
     * Read-only preview based on each subscription's billing allocation.
     * Works with prepaid across years and installments; never contacts MikroTik.
     */
    // The special NON AKTIF customer is exempt from recurring billing and router automation.
    private function isNonAktifCustomer($name)
    {
        return strtoupper(trim((string) $name)) === 'NON AKTIF';
    }

    private function previewPaymentStatus()
    {
        $periodStart = Carbon::now('Asia/Jakarta')->startOfMonth();
        $periodEnd = $periodStart->copy()->addMonth();
        $periodExpression = 'COALESCE(billing_period, DATE(payment_date))';

        $payments = DB::table('invoice')
            ->select('langganan_id')
            ->selectRaw('COALESCE(SUM(bayar),0) AS total_bayar')
            ->whereRaw($periodExpression . ' >= ?', [$periodStart->toDateString()])
            ->whereRaw($periodExpression . ' < ?', [$periodEnd->toDateString()])
            ->groupBy('langganan_id')
            ->pluck('total_bayar', 'langganan_id');

        $active = Langganan::where('langganan.status', 1)
            ->leftJoin('customer', 'customer.id', '=', 'langganan.customer_id')
            ->select('langganan.id', 'langganan.customer_id',
                'langganan.harga', 'langganan.harga_pajak',
                'customer.nama as nama_customer')
            ->orderBy('langganan.id')->get();

        $unpaid = 0;
        $partial = 0;
        $paid = 0;
        $totalOutstanding = 0;
        $nonAktifCount = 0;
        foreach ($active as $subscription) {
            if ($this->isNonAktifCustomer($subscription->nama_customer)) {
                $nonAktifCount++;
                continue;
            }
            $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
            $receivedForPeriod = (int) $payments->get($subscription->id, 0);
            if ($charge <= 0) {
                $this->warn('Tarif tidak valid pada langganan #' . $subscription->id);
                continue;
            }
            if ($receivedForPeriod >= $charge) {
                $paid++;
                continue;
            }
            $totalOutstanding += $charge - $receivedForPeriod;
            if ($receivedForPeriod > 0) {
                $partial++;
            } else {
                $unpaid++;
            }
        }

        $this->info('PREVIEW SAJA - tidak mengubah status atau MikroTik');
        $this->line('Periode tagihan: ' . $periodStart->format('Y-m'));
        $this->line('Langganan dikecualikan (customer NON AKTIF): ' . $nonAktifCount);
        $this->line('Langganan aktif lunas: ' . $paid);
        $this->line('Langganan aktif cicilan/belum lunas: ' . $partial);
        $this->line('Langganan aktif belum bayar: ' . $unpaid);
        $this->line('Total sisa tagihan: Rp ' . number_format($totalOutstanding, 0, ',', '.'));
        $this->warn('Perkiraan saja: selain NON AKTIF, aturan pengecualian layanan lain dan status historis belum diperhitungkan.');
        return 0;
    }

    public function handle()
    {
        // Preview is always read-only; local test DB is never allowed to
        // execute the legacy MikroTik changes from this command.
        if ($this->option('preview')) {
            return $this->previewPaymentStatus();
        }
        if (app()->environment('local')
            && DB::connection()->getDatabaseName() === 'payment_test') {
            $this->warn('payment:check tanpa --preview diblokir pada payment_test.');
            return 1;
        }
        $customer = Customer::all();
        $langganan = Langganan::with('customer')->get();
        $layanan = Layanan::all();
        $res = "";
        $ftth = [];
        $pppoe = [];
        $hotspot = [];
        $binding = [];

         
        foreach($langganan->where('status','=',1) as $lgg)
        {
            if ($lgg->customer && $this->isNonAktifCustomer($lgg->customer->nama)) {
                continue;
            }
                
            $jumlah = 0;
            $first_day = Carbon::create(date("Y"),date("m"), 1, 00,00,00);
            $last_day = Carbon::create(date("Y"),date("m"), 15, 23,59,59);
            
            foreach ($lgg->invoice->where('payment_date','>=', $first_day)->where('payment_date','<=',$last_day)->where('langganan_id','=',$lgg->id) as $invoice){
                $jumlah += $invoice->bayar;
            }
            $tagihan = $lgg->harga+$lgg->harga_pajak;
            if ($jumlah < $lgg->harga+$lgg->harga_pajak){
                // echo "jumlah: ".$jumlah." tagihan: ".($lgg->harga+$lgg->harga_pajak)."\n";
                $lgn = Langganan::with('layanan','invoice','customer')
                ->join('invoice','invoice.langganan_id','=','langganan.id')
                ->where('invoice.payment_date','>=', $first_day)->where('invoice.payment_date','<=',$last_day)
                ->where('langganan.id','=',$lgg->id)
                ->get();
                
                    
                if(count($lgn)>0)
                {
                    // return dd($lgn);
                    $lg = Langganan::select('langganan.id as langganan_id', 'layanan.nama as nama_layanan', 'langganan.layanan_id', 'customer.cust_id','langganan.username')
                        ->distinct()
                        ->join('customer','customer.id','=','langganan.customer_id')
                        ->join('layanan','layanan.id','langganan.layanan_id')
                        ->where('langganan.id','=',$lgg->id)
                        ->orderby('customer.id','ASC')
                        ->get();
                    foreach($lg as $l){
                        if(Str::contains($l->nama_layanan,"FTTH")){
                            array_push($ftth,$l);
                        }else if(Str::contains($l->nama_layanan,"PPPOE")){
                            array_push($pppoe,$l);
                        }else if(Str::contains($l->nama_layanan,"HOTSPOT")){
                            if(Str::contains($l->nama_layanan,"BINDING")){
                                array_push($binding,$l);
                            }else{
                                array_push($hotspot,$l);
                            }
                        }
                    }
                } 
            }
        }
            
        // Set Offline yang belum lunas
        $mikroftth=New Mikromon();
        $res.=$mikroftth->setMikrotik($ftth,"FTTH",0);
        $mikropppoe=New Mikromon();
        $res.=$mikropppoe->setMikrotik($pppoe,"PPPOE",0);
        $mikrobinding=New Mikromon();
        $res.=$mikrobinding->setMikrotik($binding,"HOTSPOT BINDING",0);
        $mikrohotspot=New Mikromon();
        $res.=$mikrohotspot->setMikrotik($hotspot,"HOTSPOT",0);
        
        echo $res;
    }
}
