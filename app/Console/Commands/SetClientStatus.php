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
    protected $signature = 'setstatus:cron {--preview : Simulasi perhitungan bulan tagihan tanpa mengubah MikroTik} {--month= : Bulan simulasi YYYY-MM, hanya untuk preview} {--receipt= : Periksa alokasi nomor nota dalam preview} {--risk-details : Tampilkan ID langganan yang terdeteksi cron lama tetapi belum lunas}';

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
      $requestedMonth = $this->option('month');
      if ($requestedMonth !== null && $requestedMonth !== '') {
        if (!preg_match('/^(20[0-9]{2})-(0[1-9]|1[0-2])$/', $requestedMonth)) {
          $this->error('Format --month tidak valid. Gunakan YYYY-MM, misalnya 2027-01.');
          return 1;
        }
        $start = Carbon::createFromFormat('!Y-m-d', $requestedMonth . '-01');
      } else {
        $start = Carbon::now('Asia/Jakarta')->startOfMonth();
      }
      $end = $start->copy()->addMonth();
      $period = 'COALESCE(billing_period, DATE(payment_date))';

      $receiptNumber = $this->option('receipt');
      if ($receiptNumber !== null && $receiptNumber !== '') {
        // Print the exact source allocations without changing any invoice.
        $lines = DB::table('invoice')
          ->where('nomor', $receiptNumber)
          ->whereRaw($period . ' >= ?', [$start->toDateString()])
          ->whereRaw($period . ' < ?', [$end->toDateString()])
          ->select('langganan_id', 'nama_layanan', 'bayar', 'harga')
          ->get();
        $this->line('--- NOTA ' . $receiptNumber . ' / ' . $start->format('Y-m') . ' ---');
        if ($lines->isEmpty()) {
          $this->warn('Tidak ditemukan detail nota untuk periode ini.');
        } else {
          foreach ($lines->groupBy('langganan_id') as $subscriptionId => $receiptLines) {
            $subscription = DB::table('langganan')
              ->where('id', $subscriptionId)
              ->first(['harga', 'harga_pajak', 'status']);
            $charge = $subscription
              ? (int) $subscription->harga + (int) $subscription->harga_pajak
              : null;
            // This is the *old* cron criterion, not an accurate paid status:
            // it only detects invoice rows dated on the 1st through 5th.
            $legacyDetected = DB::table('invoice')
              ->where('langganan_id', $subscriptionId)
              ->where('payment_date', '>=', $start->toDateTimeString())
              ->where('payment_date', '<', $start->copy()->addDays(5)->toDateTimeString())
              ->exists();
            $this->line(
              'Langganan #' . $subscriptionId
              . ' | ' . ($receiptLines->first()->nama_layanan ?: '-')
              . ' | detail=' . $receiptLines->count()
              . ' | bayar nota=Rp ' . number_format($receiptLines->sum('bayar'), 0, ',', '.')
              . ' | tarif sekarang=' . ($charge === null ? 'tidak ditemukan'
                : 'Rp ' . number_format($charge, 0, ',', '.'))
              . ' | status=' . ($subscription ? $subscription->status : 'tidak ditemukan')
              . ' | cron lama tanggal 1-5=' . ($legacyDetected ? 'TERDETEKSI' : 'TIDAK TERDETEKSI')
            );
          }
          $this->warn('Kolom cron lama hanya meniru filter tanggal 1-5; tidak memeriksa pelunasan atau status router.');
        }
      }

      $paidAmounts = DB::table('invoice')
        ->select('langganan_id')
        ->selectRaw('COALESCE(SUM(bayar), 0) AS total_bayar')
        ->whereRaw($period . ' >= ?', [$start->toDateString()])
        ->whereRaw($period . ' < ?', [$end->toDateString()])
        ->groupBy('langganan_id')
        ->pluck('total_bayar', 'langganan_id');

      // Reconstruct known payment availability at the scheduled day-6
      // cutoff, 01:00 WIB. Historical invoice rows with NULL received_at
      // cannot reliably be assigned to before or after this time.
      $cutoff = $start->copy()->addDays(5)->setTime(1, 0, 0);
      $knownAtCutoff = DB::table('invoice')
        ->select('langganan_id')
        ->selectRaw('COALESCE(SUM(bayar), 0) AS total_bayar')
        ->whereRaw($period . ' >= ?', [$start->toDateString()])
        ->whereRaw($period . ' < ?', [$end->toDateString()])
        ->whereNotNull('received_at')
        ->where('received_at', '<=', $cutoff->toDateTimeString())
        ->groupBy('langganan_id')
        ->pluck('total_bayar', 'langganan_id');

      $unknownAtCutoff = DB::table('invoice')
        ->select('langganan_id')
        ->whereRaw($period . ' >= ?', [$start->toDateString()])
        ->whereRaw($period . ' < ?', [$end->toDateString()])
        ->whereNull('received_at')
        ->distinct()->pluck('langganan_id')->flip();

      // Legacy day-6 activation checks invoice existence on calendar days 1-5,
      // without checking the sum paid against the subscription tariff.
      $legacyDetectedIds = DB::table('invoice')
        ->where('payment_date', '>=', $start->toDateTimeString())
        ->where('payment_date', '<', $start->copy()->addDays(5)->toDateTimeString())
        ->distinct()->pluck('langganan_id')->flip();

      $subscriptions = DB::table('langganan')
        ->leftJoin('customer', 'customer.id', '=', 'langganan.customer_id')
        ->select('langganan.id', 'langganan.status', 'langganan.harga',
          'langganan.harga_pajak', 'customer.nama AS nama_customer')
        ->orderBy('langganan.id')->get();

      // Keep active and inactive subscriptions separate. Inactive historical
      // subscriptions are not automatically collectible arrears.
      $groups = [
        'aktif' => ['paid' => 0, 'partial' => 0, 'unpaid' => 0,
          'invalid' => 0, 'outstanding' => 0],
        'tidak_aktif' => ['paid' => 0, 'partial' => 0, 'unpaid' => 0,
          'invalid' => 0, 'outstanding' => 0],
      ];
      $excluded = 0;
      $legacyPartialWouldEnable = 0;
      $legacyMissesPaid = 0;
      $legacyMatchesPaid = 0;
      $cutoffKnownPaid = 0;
      $cutoffKnownPartial = 0;
      $cutoffKnownUnpaid = 0;
      $cutoffUnknownHistory = 0;
      $latePaidCount = 0;
      $riskRows = [];
      foreach ($subscriptions as $subscription) {
        if (strtoupper(trim((string) $subscription->nama_customer)) === 'NON AKTIF') {
          $excluded++;
          continue;
        }

        $group = (int) $subscription->status === 1 ? 'aktif' : 'tidak_aktif';
        $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
        if ($charge <= 0) {
          $groups[$group]['invalid']++;
          $this->warn('Tarif tidak valid pada langganan #' . $subscription->id
            . ' (status: ' . $group . ')');
          continue;
        }

        $received = (int) $paidAmounts->get($subscription->id, 0);
        if ($group === 'aktif') {
          if ($unknownAtCutoff->has($subscription->id)) {
            // Unknown historical receipt dates make cutoff status uncertain.
            $cutoffUnknownHistory++;
          } else {
            $knownAmount = (int) $knownAtCutoff->get($subscription->id, 0);
            if ($knownAmount >= $charge) {
              $cutoffKnownPaid++;
            } elseif ($knownAmount > 0) {
              $cutoffKnownPartial++;
            } else {
              $cutoffKnownUnpaid++;
            }
            if ($knownAmount < $charge && $received >= $charge) {
              $latePaidCount++;
            }
          }
          $legacyDetected = $legacyDetectedIds->has($subscription->id);
          if ($legacyDetected && $received < $charge) {
            $legacyPartialWouldEnable++;
            if ($this->option('risk-details')) {
              $riskRows[] = [
                'id' => $subscription->id,
                'charge' => $charge,
                'received' => $received,
                'unknown_history' => $unknownAtCutoff->has($subscription->id),
              ];
            }
          } elseif (!$legacyDetected && $received >= $charge) {
            $legacyMissesPaid++;
          } elseif ($legacyDetected && $received >= $charge) {
            $legacyMatchesPaid++;
          }
        }
        if ($received >= $charge) {
          $groups[$group]['paid']++;
        } elseif ($received > 0) {
          $groups[$group]['partial']++;
          $groups[$group]['outstanding'] += $charge - $received;
        } else {
          $groups[$group]['unpaid']++;
          $groups[$group]['outstanding'] += $charge;
        }
      }

      $this->info('PREVIEW SAJA - tidak ada perubahan database atau MikroTik');
      $this->line('Periode tagihan: ' . $start->format('Y-m'));
      $this->line('Langganan NON AKTIF dikecualikan (semua status): ' . $excluded);
      foreach (['aktif' => 'AKTIF (status=1)', 'tidak_aktif' => 'TIDAK AKTIF (status selain 1)'] as $key => $label) {
        $data = $groups[$key];
        $this->line('--- ' . $label . ' ---');
        $this->line('Lunas: ' . $data['paid']);
        $this->line('Bayar sebagian: ' . $data['partial']);
        $this->line('Belum bayar: ' . $data['unpaid']);
        $this->line('Tarif tidak valid: ' . $data['invalid']);
        $this->line('Sisa tagihan teoritis: Rp '
          . number_format($data['outstanding'], 0, ',', '.'));
      }
      $this->line('--- KETERSEDIAAN PEMBAYARAN PADA CRON TANGGAL 6 ---');
      $this->line('Batas waktu: ' . $cutoff->format('Y-m-d H:i:s') . ' WIB');
      $this->line('Diketahui lunas sebelum/saat cutoff: ' . $cutoffKnownPaid);
      $this->line('Diketahui bayar sebagian saat cutoff: ' . $cutoffKnownPartial);
      $this->line('Belum ada pembayaran tercatat saat cutoff: ' . $cutoffKnownUnpaid);
      $this->line('Tidak pasti (invoice historis tanpa received_at): ' . $cutoffUnknownHistory);
      $this->line('Baru diketahui lunas setelah cutoff: ' . $latePaidCount);
      // One concise cross-check line remains visible even when the terminal
      // suppresses/truncates repeated informational output.
      $this->info('RINGKASAN CUTOFF: pasti_lunas=' . $cutoffKnownPaid
        . ', sebagian=' . $cutoffKnownPartial
        . ', tanpa_bukti_pembayaran=' . $cutoffKnownUnpaid
        . ', historis_tanggal_tidak_diketahui=' . $cutoffUnknownHistory
        . ', lunas_sesudah_cutoff=' . $latePaidCount);
      $this->warn('Tanpa bukti pembayaran saat cutoff bukan bukti belum membayar; invoice historis tidak dapat diberi tanggal kas secara asumsi.');
      $this->warn('Audit waktu menggunakan received_at tersimpan; tidak merekonstruksi perubahan atau penghapusan invoice di masa lalu.');
      $this->line('--- PERBANDINGAN FILTER CRON LAMA (langganan aktif, tarif valid) ---');
      $this->line('Lunas dan terdeteksi tanggal 1-5: ' . $legacyMatchesPaid);
      $this->line('Belum lunas tetapi terdeteksi tanggal 1-5: ' . $legacyPartialWouldEnable);
      $this->line('Lunas tetapi tidak terdeteksi tanggal 1-5: ' . $legacyMissesPaid);
      if ($this->option('risk-details')) {
        $this->line('--- DETAIL RISIKO ENABLE SEBELUM LUNAS (maksimal 25) ---');
        foreach (array_slice($riskRows, 0, 25) as $risk) {
          $this->line('Langganan #' . $risk['id']
            . ' | tarif=Rp ' . number_format($risk['charge'], 0, ',', '.')
            . ' | pembayaran periode=Rp ' . number_format($risk['received'], 0, ',', '.')
            . ' | kekurangan=Rp ' . number_format($risk['charge'] - $risk['received'], 0, ',', '.')
            . ' | riwayat received_at kosong=' . ($risk['unknown_history'] ? 'YA' : 'TIDAK'));
        }
        foreach (array_slice($riskRows, 0, 25) as $risk) {
          $this->line('--- INVOICE LANGGANAN #' . $risk['id'] . ' ---');
          $invoiceLines = DB::table('invoice')
            ->where('langganan_id', $risk['id'])
            ->where(function ($query) use ($period, $start, $end) {
              $query->where(function ($q) use ($period, $start, $end) {
                $q->whereRaw($period . ' >= ?', [$start->toDateString()])
                  ->whereRaw($period . ' < ?', [$end->toDateString()]);
              })->orWhere(function ($q) use ($start) {
                $q->where('payment_date', '>=', $start->toDateTimeString())
                  ->where('payment_date', '<', $start->copy()->addDays(5)->toDateTimeString());
              });
            })
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get(['id', 'nomor', 'billing_period', 'payment_date', 'received_at', 'bayar']);
          foreach ($invoiceLines as $line) {
            $this->line('invoice_id=' . $line->id
              . ' | nota=' . ($line->nomor === null ? 'NULL' : $line->nomor)
              . ' | billing_period=' . ($line->billing_period ?: 'NULL')
              . ' | payment_date=' . ($line->payment_date ?: 'NULL')
              . ' | received_at=' . ($line->received_at ?: 'NULL')
              . ' | bayar=Rp ' . number_format($line->bayar, 0, ',', '.'));
          }
        }
        $this->line('Total kandidat: ' . count($riskRows));
        $this->warn('Ini membandingkan invoice saat ini dengan filter cron lama, bukan bukti layanan pernah diaktifkan.');
      }
      $this->warn('Angka ini hanya audit kecocokan query, bukan keputusan router atau daftar tindakan.');
      $this->warn('Invoice tanggal 1-5 belum tentu berarti pembayaran lunas.');
      $this->warn('Sisa tagihan pada langganan tidak aktif bukan otomatis piutang.');
      $this->warn('Preview tidak menentukan keputusan enable/disable MikroTik.');
      return 0;
    }

    public function handle()
    {
      if ($this->option('preview')) {
        return $this->previewBillingStatus();
      }
      if ($this->option('month') !== null || $this->option('receipt') !== null
          || $this->option('risk-details')) {
        $this->error('--month, --receipt dan --risk-details hanya dapat digunakan bersama --preview.');
        return 1;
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
