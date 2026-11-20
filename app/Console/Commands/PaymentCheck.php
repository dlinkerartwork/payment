<?php

namespace App\Console\Commands;

use App\Mikromon;
use App\Support\BillingStatusDecision;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PaymentCheck extends Command
{
    protected $signature = 'payment:check {--preview : Audit tanpa perubahan MikroTik} {--month= : Periode YYYY-MM untuk preview} {--audit-details : Audit daftar kandidat isolir (preview saja)} {--apply : Isolir eksplisit tanggal 16 (production saja)}';

    protected $description = 'Audit pembayaran bulan berjalan untuk pemeriksaan tanggal 16';

    private function billingPlan(Carbon $start)
    {
        $end = $start->copy()->addMonth();
        $cutoff = $start->copy()->day(16)->setTime(1, 0, 0);
        $period = 'COALESCE(billing_period, DATE(payment_date))';

        // Period and actual receipt date are different concepts. Count only
        // known cash received BEFORE the 16th at 01:00 WIB. Historical rows
        // without received_at cannot prove cash timing: protect from isolir.
        $paidAmounts = DB::table('invoice')
            ->select('langganan_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN received_at < ? THEN bayar ELSE 0 END), 0) AS known_bayar',
                [$cutoff->toDateTimeString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN received_at IS NULL THEN 1 ELSE 0 END), 0) AS unknown_rows')
            ->whereRaw($period . ' >= ?', [$start->toDateString()])
            ->whereRaw($period . ' < ?', [$end->toDateString()])
            ->groupBy('langganan_id')
            ->get()
            ->keyBy('langganan_id');

        // Only currently active subscriptions can be isolated. The check
        // deliberately includes subscriptions with NO invoice at all.
        $subscriptions = DB::table('langganan')
            ->leftJoin('customer', 'customer.id', '=', 'langganan.customer_id')
            ->leftJoin('layanan', 'layanan.id', '=', 'langganan.layanan_id')
            ->where('langganan.status', 1)
            ->select('langganan.id', 'langganan.status', 'langganan.harga',
                'langganan.harga_pajak', 'langganan.layanan_id',
                'langganan.username', 'customer.nama AS nama_customer',
                'customer.cust_id', 'layanan.nama AS nama_layanan')
            ->orderBy('langganan.id')
            ->get();

        $counts = ['paid' => 0, 'partial' => 0, 'unpaid' => 0,
            'invalid' => 0, 'excluded' => 0, 'uncertain' => 0, 'missing_router_data' => 0, 'shared_cust_id' => 0];
        $outstanding = 0;
        $targets = [];

        foreach ($subscriptions as $subscription) {
            if (strtoupper(trim((string) $subscription->nama_customer)) === 'NON AKTIF') {
                $counts['excluded']++;
                continue;
            }

            $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
            $allocation = $paidAmounts->get($subscription->id);
            $received = $allocation ? (int) $allocation->known_bayar : 0;
            $unknownRows = $allocation ? (int) $allocation->unknown_rows : 0;
            $decision = BillingStatusDecision::forDay16($charge, $received);
            if ($unknownRows > 0 && $decision !== 'paid' && $decision !== 'invalid') {
                // A legacy invoice could have been paid before cutoff.
                // Never isolate an uncertain historical subscription.
                $counts['uncertain']++;
                continue;
            }
            $counts[$decision]++;

            if ($decision === 'invalid') {
                $this->warn('Tarif tidak valid, tidak akan diubah: langganan #' . $subscription->id);
                continue;
            }
            if (!BillingStatusDecision::shouldDisable(
                $subscription->status, $subscription->nama_customer, $charge, $received
            )) {
                continue; // Paid, exempt or inactive: never write to router.
            }

            $outstanding += $charge - $received;

            // Do not attempt router writes for incomplete/unrecognized targets.
            $name = (string) $subscription->nama_layanan;
            $supported = stripos($name, 'FTTH') !== false
                || stripos($name, 'PPPOE') !== false
                || stripos($name, 'HOTSPOT') !== false;
            $hotspotUserMissing = stripos($name, 'HOTSPOT') !== false
                && stripos($name, 'BINDING') === false
                && trim((string) $subscription->username) === '';
            $hotspotUserShared = stripos($name, 'HOTSPOT') !== false
                && stripos($name, 'BINDING') === false
                && !$hotspotUserMissing
                && DB::table('langganan')->where('username', $subscription->username)->count() > 1;
            if (!$supported || !$subscription->cust_id || $hotspotUserMissing || $hotspotUserShared) {
                $counts['missing_router_data']++;
                $this->warn('Target router tidak lengkap/dikenal, dilewati: langganan #' . $subscription->id);
                continue;
            }

            // One router comment may refer to several subscriptions sharing
            // a customer ID. Never change one without router-level mapping.
            $shared = DB::table('langganan')
                ->join('customer', 'customer.id', '=', 'langganan.customer_id')
                ->where('customer.cust_id', $subscription->cust_id)
                ->count();
            if ($shared > 1) {
                $counts['shared_cust_id']++;
                continue;
            }

            $targets[] = $subscription;
        }

        return [$counts, $outstanding, $targets];
    }

    /**
     * Audit the exact target list produced by billingPlan, without router
     * connections or writes. Only inspect the current snapshot of the DB.
     */
    private function auditTargets($targets, Carbon $start)
    {
        $cutoff = $start->copy()->day(16)->setTime(1, 0, 0)->toDateTimeString();
        $end = $start->copy()->addMonth()->toDateString();
        $periodExpression = 'COALESCE(billing_period, DATE(payment_date))';
        $this->line('--- AUDIT DETAIL KANDIDAT (READ-ONLY) ---');
        $this->line('Periode: ' . $start->format('Y-m') . ' | cutoff: ' . $cutoff . ' WIB');
        $this->line('Data status adalah snapshot saat ini, bukan rekonstruksi router/tanggal historis.');

        $flagged = 0;
        $clean = 0;
        $withHistory = 0;
        foreach ($targets as $subscription) {
            $rows = DB::table('invoice')
                ->where('langganan_id', $subscription->id)
                ->get(['id', 'bayar', 'billing_period', 'payment_date', 'received_at']);

            $known = 0;
            $late = 0;
            $unknown = 0;
            $periodRows = 0;
            $otherPeriodRows = 0;
            foreach ($rows as $invoice) {
                $periodDate = $invoice->billing_period
                    ? substr((string) $invoice->billing_period, 0, 10)
                    : substr((string) $invoice->payment_date, 0, 10);
                if ($periodDate >= $start->toDateString() && $periodDate < $end) {
                    $periodRows++;
                    if ($invoice->received_at === null) {
                        $unknown++;
                    } elseif ((string) $invoice->received_at < $cutoff) {
                        $known += (int) $invoice->bayar;
                    } else {
                        $late += (int) $invoice->bayar;
                    }
                } else {
                    $otherPeriodRows++;
                }
            }

            $sameCustomerSubs = DB::table('langganan')
                ->join('customer', 'customer.id', '=', 'langganan.customer_id')
                ->where('customer.cust_id', $subscription->cust_id)
                ->count();

            $charge = (int) $subscription->harga + (int) $subscription->harga_pajak;
            $flags = [];
            if ($unknown > 0) {
                $flags[] = 'RECEIVED_AT_NULL';
            }
            if ($late > 0) {
                $flags[] = 'PEMBAYARAN_SETELAH_CUTOFF';
            }
            $notes = [];
            if ($otherPeriodRows > 0) {
                $withHistory++;
                $notes[] = 'INVOICE_PERIODE_LAIN';
            }
            if ($sameCustomerSubs > 1) {
                $flags[] = 'CUST_ID_DIPAKAI_BEBERAPA_LANGGANAN';
            }
            if (stripos((string) $subscription->nama_customer, 'NON ISOLIR') !== false) {
                $flags[] = 'NAMA_NON_ISOLIR_PERLU_ATURAN_KHUSUS';
            }
            if ($known >= $charge) {
                $flags[] = 'LUNAS_PERIKSA_KONSISTENSI';
            }
            // Same-service customer identifier in router comments has not
            // been independently confirmed. No flag implies safe to apply.
            if ($flags) {
                $flagged++;
            } else {
                $clean++;
            }

            $this->line(
                'Langganan #' . $subscription->id
                . ' | layanan=' . ($subscription->nama_layanan ?: '-')
                . ' | tarif=Rp ' . number_format($charge, 0, ',', '.')
                . ' | kas_sebelum_cutoff=Rp ' . number_format($known, 0, ',', '.')
                . ' | sisa_cutoff=Rp ' . number_format(max(0, $charge - $known), 0, ',', '.')
                . ' | detail_periode=' . $periodRows
                . ' | detail_lain=' . $otherPeriodRows
                . ' | kas_setelah_cutoff=Rp ' . number_format($late, 0, ',', '.')
                . ' | tanggal_kas_NULL=' . $unknown
                . ' | langganan_se-cust_id=' . $sameCustomerSubs
                . ' | pemeriksaan=' . ($flags ? implode(',', $flags) : 'TIDAK_ADA_FLAG_RISIKO')
                . ' | informasi=' . ($notes ? implode(',', $notes) : 'TIDAK_ADA')
            );
        }
        $this->line('Total kandidat yang diaudit: ' . count($targets));
        $this->line('Dengan flag risiko: ' . $flagged . ' | tanpa flag risiko: ' . $clean);
        $this->line('Dengan informasi invoice periode lain: ' . $withHistory);
        $this->warn('Tanpa flag tidak menjamin identitas router benar; bukan persetujuan isolir.');
    }

    public function handle()
    {
        if ($this->option('audit-details') && !$this->option('preview')) {
            $this->error('--audit-details hanya boleh bersama --preview.');
            return 1;
        }
        if ($this->option('preview') && $this->option('apply')) {
            $this->error('--preview dan --apply tidak boleh dipakai bersamaan.');
            return 1;
        }

        $month = $this->option('month');
        if ($month !== null && !$this->option('preview')) {
            $this->error('--month hanya untuk --preview.');
            return 1;
        }

        if (!$this->option('preview') && !$this->option('apply')) {
            $this->warn('DIBLOKIR: gunakan --preview untuk audit. --apply memerlukan persetujuan dan pengujian router.');
            return 1;
        }

        if ($this->option('apply')) {
            $this->error('EKSEKUSI ROUTER DIKUNCI: identitas router belum diverifikasi. Hanya --preview diizinkan.');
            return 1;
        }

        // Fail closed before querying subscriptions or contacting routers.
        if ($this->option('apply')) {
            if (!app()->environment('production')
                || DB::connection()->getDatabaseName() === 'payment_test') {
                $this->error('--apply hanya diizinkan pada environment production selain payment_test.');
                return 1;
            }
            if (Carbon::now('Asia/Jakarta')->day !== 16) {
                $this->error('--apply hanya boleh pada tanggal 16 WIB.');
                return 1;
            }
        }

        if ($month !== null) {
            if (!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/', $month)) {
                $this->error('Format --month harus YYYY-MM.');
                return 1;
            }
            $start = Carbon::createFromFormat('!Y-m-d', $month . '-01');
        } else {
            $start = Carbon::now('Asia/Jakarta')->startOfMonth();
        }

        list($counts, $outstanding, $targets) = $this->billingPlan($start);
        $this->info(($this->option('preview') ? 'PREVIEW SAJA' : 'EKSEKUSI DISETUJUI')
            . ' - periode ' . $start->format('Y-m'));
        $this->line('Batas waktu kas: ' . $start->copy()->day(16)->setTime(1, 0, 0)->format('Y-m-d H:i:s') . ' WIB (eksklusif)');
        $this->line('Customer NON AKTIF dikecualikan: ' . $counts['excluded']);
        $this->line('Langganan aktif lunas (tetap online): ' . $counts['paid']);
        $this->line('Langganan aktif cicilan/belum lunas: ' . $counts['partial']);
        $this->line('Langganan aktif belum bayar sama sekali: ' . $counts['unpaid']);
        $this->line('Historis received_at tidak pasti (dilewati): ' . $counts['uncertain']);
        $this->line('Tarif tidak valid (dilewati): ' . $counts['invalid']);
        $this->line('Target tidak lengkap (dilewati): ' . $counts['missing_router_data']);
        $this->line('cust_id dipakai beberapa langganan (dilewati): ' . $counts['shared_cust_id']);
        $this->line('Kandidat isolir: ' . count($targets));
        $this->line('Sisa tagihan diketahui sebelum cutoff (tidak termasuk histori tidak pasti): Rp ' . number_format($outstanding, 0, ',', '.'));

        if ($this->option('preview')) {
            if ($this->option('audit-details')) {
                $this->auditTargets($targets, $start);
            }
            $this->warn('Tidak ada perubahan MikroTik maupun database. Status/router aktual belum diverifikasi.');
            return 0;
        }

        // Group only valid, unpaid targets by exact service name. No bulk
        // disable, and no writes for paid or NON AKTIF subscriptions.
        $grouped = collect($targets)->groupBy('nama_layanan');
        foreach ($grouped as $serviceName => $rows) {
            try {
                $result = (new Mikromon())->setMikrotik($rows, $serviceName, 0);
                $this->line($result);
            } catch (\Exception $e) {
                $this->error('Gagal mengubah layanan ' . $serviceName . ': ' . $e->getMessage());
                return 1;
            }
        }

        return 0;
    }
}
