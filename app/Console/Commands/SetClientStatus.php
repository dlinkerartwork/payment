<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Langganan;
use App\Models\Layanan;
use App\Mikromon;
use App\Support\RouterBatchRunner;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use laravelcollective\remote;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Support\DaySixActivationDecision;

class SetClientStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'setstatus:cron {--preview : Simulasi perhitungan bulan tagihan tanpa mengubah MikroTik} {--month= : Bulan simulasi YYYY-MM, hanya untuk preview} {--receipt= : Periksa alokasi nomor nota dalam preview} {--risk-details : Tampilkan ID langganan yang terdeteksi cron lama tetapi belum lunas} {--apply : Aktifkan pembayaran tanggal 1-5 secara eksplisit di router}';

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

      $activationCandidates = $this->daySixActivationCandidates($start);
      list($previewGroups, $previewSkipped, $previewShared) =
        $this->daySixRouterTargetPlan($activationCandidates);
      $ready = 0;
      foreach ($previewGroups as $group) {
        $ready += count($group);
      }
      $this->line('Target aktivasi dengan data router lengkap: ' . $ready);
      $this->line('Aktivasi dilewati karena identitas bersama: ' . $previewShared);
      $this->line('Aktivasi dilewati karena data router tidak lengkap: ' . $previewSkipped);
      $this->line('Calon aktivasi tanggal 6 (kas diterima tgl 1-5 atau prepaid lunas): '
        . $activationCandidates->count());
      $this->warn('Hanya received_at diketahui yang dianggap bukti kas; historis NULL dikecualikan. Status memakai data sekarang.');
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

    /**
     * Day 6 only enables eligible subscriptions. Do not bulk-disable other
     * services; unpaid subscriptions get a separate review on day 16.
     */
    private function daySixActivationCandidates(Carbon $start)
    {
      $firstOfNextMonth = $start->copy()->addMonth();
      $afterFifth = $start->copy()->addDays(5);

      // payment_date is the billed period in this application, not the
      // date money was received. Use received_at for actual cash timing.
      // Historical NULL received_at cannot prove payment on days 1-5.
      $cash = DB::table('invoice')
        ->select('langganan_id')
        ->selectRaw('COALESCE(SUM(CASE WHEN received_at >= ? AND received_at < ? THEN bayar ELSE 0 END), 0) AS first_five',
          [$start->toDateTimeString(), $afterFifth->toDateTimeString()])
        ->selectRaw('COALESCE(SUM(CASE WHEN received_at < ? THEN bayar ELSE 0 END), 0) AS prepaid_before',
          [$start->toDateTimeString()])
        ->whereRaw('COALESCE(billing_period, DATE(payment_date)) >= ?', [$start->toDateString()])
        ->whereRaw('COALESCE(billing_period, DATE(payment_date)) < ?', [$firstOfNextMonth->toDateString()])
        ->whereNotNull('received_at')
        ->where('received_at', '<', $afterFifth->toDateTimeString())
        ->groupBy('langganan_id')
        ->get()
        ->keyBy('langganan_id');

      return DB::table('langganan')
        ->join('customer', 'customer.id', '=', 'langganan.customer_id')
        ->join('layanan', 'layanan.id', '=', 'langganan.layanan_id')
        ->where('langganan.status', '<>', 1)
        ->whereRaw("UPPER(TRIM(customer.nama)) <> 'NON AKTIF'")
        ->select('langganan.id AS langganan_id', 'langganan.status',
          'langganan.harga', 'langganan.harga_pajak', 'customer.nama AS nama_customer',
          'langganan.layanan_id', 'langganan.username',
          'customer.cust_id', 'layanan.nama AS nama_layanan')
        ->orderBy('langganan.id')
        ->get()
        ->filter(function ($subscription) use ($cash) {
          $allocation = $cash->get($subscription->langganan_id);
          return DaySixActivationDecision::shouldActivate(
            $subscription->status,
            $subscription->nama_customer,
            (int) $subscription->harga + (int) $subscription->harga_pajak,
            $allocation ? $allocation->first_five : 0,
            $allocation ? $allocation->prepaid_before : 0
          );
        })->values();
    }

    private function daySixRouterTargetPlan($candidates)
    {
      $groups = [];
      $skipped = 0;
      $sharedIds = 0;
      foreach ($candidates as $candidate) {
        $name = (string) $candidate->nama_layanan;
        $supported = stripos($name, 'FTTH') !== false
          || stripos($name, 'PPPOE') !== false
          || stripos($name, 'HOTSPOT') !== false;
        $requiresUsername = stripos($name, 'HOTSPOT') !== false
          && stripos($name, 'BINDING') === false;
        $userMissing = $requiresUsername && trim((string) $candidate->username) === '';
        $userShared = $requiresUsername && !$userMissing
          && DB::table('langganan')->where('username', $candidate->username)->count() > 1;
        if (!$supported || !$candidate->cust_id || $userMissing || $userShared) {
          $skipped++;
          continue;
        }
        $count = DB::table('langganan')
          ->join('customer', 'customer.id', '=', 'langganan.customer_id')
          ->where('customer.cust_id', $candidate->cust_id)
          ->count();
        if ($count > 1) {
          $sharedIds++;
          continue;
        }
        $groups[$name][] = $candidate;
      }

      return [$groups, $skipped, $sharedIds];
    }

    private function activatePaidEarlyMonth()
    {
      $start = Carbon::now('Asia/Jakarta')->startOfMonth();
      $candidates = $this->daySixActivationCandidates($start);

      list($groups, $skipped, $sharedIds) = $this->daySixRouterTargetPlan($candidates);
      $this->line('Tanggal 6 - calon aktivasi: ' . $candidates->count());
      $this->line('Data router tidak lengkap/dikenal, dilewati: ' . $skipped);
      $this->line('cust_id dipakai beberapa langganan, dilewati: ' . $sharedIds);
      // Remains unreachable while --apply is locked. One failure must not
      // interrupt unrelated subscriptions or be reported as success.
      $targets = [];
      foreach ($groups as $serviceName => $rows) {
        foreach ($rows as $row) {
          $targets[] = $row;
        }
      }
      $report = RouterBatchRunner::run($targets, function ($target) {
        return (new Mikromon())->setMikrotik(collect([$target]), $target->nama_layanan, 1, true);
      });
      $this->line('Aktivasi terverifikasi: ' . count($report['success']));
      $this->line('Aktivasi gagal/tidak terverifikasi: ' . count($report['failed']));
      foreach ($report['failed'] as $id => $reason) {
        $this->error('Langganan #' . $id . ': ' . $reason);
      }
      return $report['failed'] ? 1 : 0;
    }

    public function handle()
    {
      if ($this->option('preview') && $this->option('apply')) {
        $this->error('--preview dan --apply tidak boleh bersamaan.');
        return 1;
      }
      if ($this->option('preview')) {
        return $this->previewBillingStatus();
      }
      if ($this->option('month') !== null || $this->option('receipt') !== null
          || $this->option('risk-details')) {
        $this->error('--month, --receipt dan --risk-details hanya untuk --preview.');
        return 1;
      }
      if (!$this->option('apply')) {
        $this->warn('DIBLOKIR: jalankan --preview untuk audit. Eksekusi router membutuhkan --apply.');
        return 1;
      }
      if ($this->option('apply')) {
        $this->error('EKSEKUSI ROUTER DIKUNCI: identitas router belum diverifikasi. Hanya --preview diizinkan.');
        return 1;
      }
      if (!app()->environment('production')
          || DB::connection()->getDatabaseName() === 'payment_test') {
        $this->error('--apply hanya diizinkan pada environment production selain payment_test.');
        return 1;
      }
      if (Carbon::now('Asia/Jakarta')->day !== 6) {
        $this->error('--apply hanya boleh pada tanggal 6 WIB.');
        return 1;
      }
      return $this->activatePaidEarlyMonth();
    }
}
