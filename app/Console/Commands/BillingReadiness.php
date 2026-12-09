<?php

namespace App\Console\Commands;

use App\Support\BillingReadinessReport;
use Illuminate\Console\Command;

class BillingReadiness extends Command
{
    protected $signature = 'billing:readiness {file : JSON ringkasan audit tanpa data pribadi}';
    protected $description = 'Laporan kesiapan isolir offline, tanpa DB/router dan tanpa izin --apply';

    public function handle()
    {
        $path = (string) $this->argument('file');
        if (!is_file($path) || !is_readable($path)) {
            $this->error('File ringkasan tidak ditemukan atau tidak terbaca.');
            return 1;
        }
        if (filesize($path) > 1048576) {
            $this->error('File ringkasan melebihi 1 MiB.');
            return 1;
        }
        $data = json_decode(file_get_contents($path), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            $this->error('File ringkasan JSON tidak valid.');
            return 1;
        }

        $report = BillingReadinessReport::evaluate($data);
        $this->line('KEPUTUSAN=' . $report['status'] . ' | apply_allowed=NO');
        $this->line('Jumlah pemeriksaan/penahan=' . count($report['issues']));
        foreach ($report['issues'] as $issue) {
            $this->line('PENAHAN=' . $issue);
        }
        $this->warn('Ringkasan offline bukan otorisasi. Tidak ada koneksi DB atau MikroTik.');
        // Deliberately always nonzero: never use this command as an apply gate.
        return 1;
    }
}
