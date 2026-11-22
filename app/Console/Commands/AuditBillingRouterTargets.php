<?php

namespace App\Console\Commands;

use App\Support\BillingRouterTargetAudit;
use Illuminate\Console\Command;

class AuditBillingRouterTargets extends Command
{
    protected $signature = 'billing:audit-router-targets {file : Manifest lokal kandidat dan target router}';
    protected $description = 'Audit konsistensi kandidat pembayaran dengan target router tanpa DB, router, atau pengungkapan identitas';

    public function handle()
    {
        $path = (string) $this->argument('file');
        if (!is_file($path) || !is_readable($path)) {
            $this->error('File manifest tidak ditemukan atau tidak terbaca.');
            return 1;
        }
        if (filesize($path) > 1048576) {
            $this->error('File manifest melebihi 1 MiB.');
            return 1;
        }
        $document = json_decode(file_get_contents($path), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($document)) {
            $this->error('Manifest JSON tidak valid.');
            return 1;
        }

        $report = BillingRouterTargetAudit::audit($document);
        foreach (['ftth', 'pppoe', 'binding', 'userman'] as $service) {
            $item = $report[$service];
            $c = $item['counts'];
            $this->line(strtoupper($service)
                . ' | kandidat=' . $c['billing']
                . ' | target_router=' . $c['router']
                . ' | hilang=' . $c['missing']
                . ' | tambahan=' . $c['extra']
                . ' | kandidat_ganda=' . $c['duplicate_billing']
                . ' | router_ganda=' . $c['duplicate_router']
                . ' | invalid=' . $c['invalid']
                . ' | hasil=' . ($item['valid'] ? 'COCOK_FORMAT' : 'PERLU_REVIEW'));
        }
        $this->line('KESELURUHAN=' . ($report['overall']['valid'] ? 'COCOK_FORMAT' : 'PERLU_REVIEW'));
        $this->warn('Hanya audit manifest lokal. Hasil cocok tidak membuktikan kepemilikan router atau hak isolir.');
        $this->warn('Jangan bagikan manifest asli yang mengandung ID pelanggan atau username.');
        return $report['overall']['valid'] ? 0 : 1;
    }
}
