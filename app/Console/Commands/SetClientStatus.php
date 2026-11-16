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

class SetClientStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'setstatus:cron {--preview : Simulasi perhitungan bulan tagihan tanpa mengubah MikroTik}';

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
     * Read-only monthly billing review. This deliberately does not simulate
     * router state, network profiles, or the legacy bulk-disable sequence.
     */
    private function previewBillingStatus()
    {
      $start = Carbon::now('Asia/Jakarta')->startOfMonth();
      $end = $start->copy()->addMonth();
      $period = 'COALESCE(billing_period, DATE(payment_date))';

      $paidAmounts = DB::table('invoice')
        ->select('langganan_id')
        ->selectRaw('COALESCE(SUM(bayar), 0) AS total_bayar')
        ->whereRaw($period . ' >= ?', [$start->toDateString()])
        ->whereRaw($period . ' < ?', [$end->toDateString()])
        ->groupBy('langganan_id')
        ->pluck('total_bayar', 'langganan_id');

      $subscriptions = DB::table('langganan')
        ->leftJoin('customer', 'customer.id', '=', 'langganan.customer_id')
        ->select('langganan.id', 'langganan.status', 'langganan.harga',
          'langganan.harga_pajak', 'customer.nama AS nama_customer')
        ->orderBy('langganan.id')->get();

      $excluded = 0;
      $paid = 0;
      $partial = 0;
      $unpaid = 0;
      $invalid = 0;
      $outstanding = 0;
      foreach ($subscriptions as $subscription) {
        if (strtoupper(trim((string) $subscription->nama_customer)) === 'NON AKTIF') {
          $excluded++;
          continue;
        }
        $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
        if ($charge <= 0) {
          $invalid++;
          $this->warn('Tarif tidak valid pada langganan #' . $subscription->id);
          continue;
        }
        $received = (int) $paidAmounts->get($subscription->id, 0);
        if ($received >= $charge) {
          $paid++;
        } elseif ($received > 0) {
          $partial++;
          $outstanding += $charge - $received;
        } else {
          $unpaid++;
          $outstanding += $charge;
        }
      }

      $this->info('PREVIEW SAJA - tidak ada perubahan database atau MikroTik');
      $this->line('Periode tagihan: ' . $start->format('Y-m'));
      $this->line('Langganan NON AKTIF dikecualikan: ' . $excluded);
      $this->line('Langganan lunas: ' . $paid);
      $this->line('Langganan bayar sebagian: ' . $partial);
      $this->line('Langganan belum bayar: ' . $unpaid);
      $this->line('Langganan tarif tidak valid: ' . $invalid);
      $this->line('Total sisa tagihan: Rp ' . number_format($outstanding, 0, ',', '.'));
      $this->warn('Cakupan: semua langganan, termasuk status tidak aktif.');
      $this->warn('Ini bukan keputusan enable/disable: status router dan aturan layanan belum dinilai.');
      return 0;
    }

    public function handle()
    {
      if ($this->option('preview')) {
        return $this->previewBillingStatus();
      }
      // Never execute the bulk router enable/disable routine from isolated tests.
      if (app()->environment('local')
          && DB::connection()->getDatabaseName() === 'payment_test') {
        $this->warn('setstatus:cron diblokir pada payment_test: tidak ada perubahan MikroTik.');
        return 1;
      }

      $layanan = Layanan::get();
        $res = "";
        foreach ($layanan as $lyn){

            $langganan = Langganan::select('langganan.id as langganan_id', 'layanan.nama as nama_layanan', 'langganan.layanan_id', 'customer.cust_id','langganan.username')
            ->distinct()
            ->join('customer','customer.id','=','langganan.customer_id')
            ->join('layanan','layanan.id','langganan.layanan_id')
            // NON AKTIF is exempt from monthly charges and any router changes.
            ->whereRaw("UPPER(TRIM(customer.nama)) <> 'NON AKTIF'")
            ->where('langganan.layanan_id','=',$lyn->id)
            ->orderby('customer.id','ASC')
            ->groupby('langganan_id')
            ->get();
            
            $mikro=New Mikromon();
            $res.=$mikro->setMikrotik($langganan,$lyn->nama,0);
            
        }

        // Mulai Set Online yang sudah bayar
        $start_date = Carbon::create(date("Y"),date("m"), 1, 00,00,00);
        $finish_date = Carbon::create(date("Y"),date("m"), 5, 23,59,59);
        foreach ($layanan as $lyn){
            $invoice = Invoice::select('langganan.layanan_id','invoice.customer_id','invoice.langganan_id as langganan_id','customer.cust_id','langganan.username','layanan.nama as nama_layanan')
            ->join('customer','customer.id','=','invoice.customer_id')
            ->join('langganan','langganan.id','=','invoice.langganan_id')
            ->join('layanan','layanan.id','=','langganan.layanan_id')
            ->whereRaw("UPPER(TRIM(customer.nama)) <> 'NON AKTIF'")
            ->where('langganan.layanan_id','=',$lyn->id)
            ->where('invoice.payment_date', '>=',$start_date)
            ->where('invoice.payment_date', '<=',$finish_date)
            ->get();
        
            if(count($invoice)>0){
                $mikro=New Mikromon();
                $res.=$mikro->setMikrotik($invoice,$lyn->nama,1);
            
            }
        }
        echo $res;
    }
}
